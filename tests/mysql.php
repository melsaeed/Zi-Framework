<?php
declare(strict_types=1);

// Run only on a dedicated, empty test database with an account scoped to that database.
use Modules\Media\MediaRepository;
use Zi\{Config, Database, Migrator};

require dirname(__DIR__) . '/bootstrap.php';
$db = new Database(Config::load());
$pdo = $db->connect();
if (!str_ends_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), '_zi_test')
    || $pdo->query('SHOW TABLES')->fetchAll() !== []) {
    throw new RuntimeException('Use an empty database ending in _zi_test');
}
$migrator = new Migrator($pdo);
foreach ([1, 2] as $run) {
    $migrator->update(static fn() => null);
}
$media = new MediaRepository($db);
$id = $media->save('sample.txt', 'text/plain', 'hello');
if (count($media->page(1)) !== 1 || $media->find($id)['payload'] !== 'hello'
    || (int) $pdo->query('SELECT COUNT(*) FROM zi_migrations')->fetchColumn() !== 1) {
    throw new RuntimeException('MySQL integration failed');
}
echo "PASS migration replay and media round trip\n";
