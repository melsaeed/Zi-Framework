<?php
declare(strict_types=1);

namespace Zi;

use PDO;

final readonly class Migrator
{
    public function __construct(private PDO $pdo) {}

    public function update(callable $after): void
    {
        $lock = 'zi:' . substr(hash('sha256', $this->pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 48);
        $acquire = $this->pdo->prepare('SELECT GET_LOCK(?, 30)');
        $acquire->execute([$lock]);
        if ((int) $acquire->fetchColumn() !== 1) {
            throw new \RuntimeException('Another deployment holds the migration lock');
        }
        try {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS zi_migrations (
                name VARCHAR(190) PRIMARY KEY, checksum CHAR(64) NOT NULL,
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
            $verifier = new SchemaVerifier($this->pdo);
            $verifier->verify('zi_migrations', [
                'columns' => ['name'=>'varchar(190)', 'checksum'=>'char(64)', 'applied_at'=>'timestamp'],
                'indexes' => ['PRIMARY'=>[true,['name']]], 'timestamps'=>['applied_at'=>true],
            ]);
            $history = $this->pdo->query('SELECT name, checksum FROM zi_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
            $scripts = [];
            $contracts = [];
            foreach (require ZI_ROOT . '/config/modules.php' as $module) {
                $schema = ZI_ROOT . "/modules/$module/schema.php";
                foreach (is_file($schema) ? require $schema : [] as $migration => $tables) {
                    $contracts["$module/$migration"] = $tables;
                }
                $files = glob(ZI_ROOT . "/modules/$module/migrations/*.sql");
                if ($files === false) {
                    throw new \RuntimeException("Cannot list migrations for $module");
                }
                foreach ($files as $file) {
                    $name = "$module/" . basename($file);
                    $sql = file_get_contents($file);
                    if ($sql === false || trim($sql) === '') {
                        throw new \RuntimeException("Unreadable or empty migration: $name");
                    }
                    $scripts[$name] = $sql;
                }
            }
            $pending = MigrationPlan::pending($scripts, $history);
            foreach ($history as $name => $_) {
                foreach ($contracts[$name] ?? [] as $table => $contract) {
                    $verifier->verify($table, $contract);
                }
            }
            $record = $this->pdo->prepare('INSERT INTO zi_migrations (name, checksum) VALUES (?, ?)');
            foreach ($pending as $name => $sql) {
                $this->pdo->exec($sql);
                foreach ($contracts[$name] ?? [] as $table => $contract) {
                    $verifier->verify($table, $contract);
                }
                $record->execute([$name, hash('sha256', $sql)]);
                echo "Applied $name\n";
            }
            $after();
        } finally {
            $this->pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }
}
