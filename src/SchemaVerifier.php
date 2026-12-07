<?php
declare(strict_types=1);

namespace Zi;

use PDO;

final readonly class SchemaVerifier
{
    public function __construct(private PDO $db) {}

    public function verify(string $table, array $contract): void
    {
        $query = $this->db->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
        $query->execute([$table]);
        if ($query->fetchColumn() !== 'InnoDB') {
            throw new \RuntimeException("Expected InnoDB table $table. Inspect the restored schema before retrying.");
        }
        $query = $this->db->prepare('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT
            FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
        $query->execute([$table]);
        $columns = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $type = preg_replace('/\bint\(\d+\)/', 'int', strtolower($row['COLUMN_TYPE']));
            $timestamp = isset($contract['timestamps'][$row['COLUMN_NAME']]);
            $columns[$row['COLUMN_NAME']] = $type . ($row['IS_NULLABLE'] === 'YES' && !$timestamp ? '?' : '');
            if ($timestamp && !in_array(strtolower((string) $row['COLUMN_DEFAULT']), ['current_timestamp','current_timestamp()'], true)) {
                throw new \RuntimeException("Missing current timestamp default on $table." . $row['COLUMN_NAME']);
            }
        }
        $query = $this->db->prepare('SELECT INDEX_NAME,COLUMN_NAME,NON_UNIQUE,SUB_PART
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY INDEX_NAME,SEQ_IN_INDEX');
        $query->execute([$table]);
        $indexes = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $name = $row['INDEX_NAME'];
            $indexes[$name] ??= ['unique'=>(int) $row['NON_UNIQUE'] === 0, 'columns'=>[]];
            $indexes[$name]['columns'][] = $row['COLUMN_NAME'] . ($row['SUB_PART'] === null ? '' : '(' . $row['SUB_PART'] . ')');
        }
        self::compare($table, $contract, $columns, $indexes);
    }

    public static function compare(string $table, array $contract, array $columns, array $indexes): void
    {
        foreach ($contract['columns'] as $name => $type) {
            if (($columns[$name] ?? null) !== $type) {
                throw new \RuntimeException("Schema mismatch on $table.$name (expected $type).");
            }
        }
        foreach ($contract['indexes'] as $name => [$unique, $keys]) {
            if (($indexes[$name] ?? null) !== ['unique'=>$unique,'columns'=>$keys]) {
                throw new \RuntimeException("Schema mismatch on index $table.$name.");
            }
        }
    }
}
