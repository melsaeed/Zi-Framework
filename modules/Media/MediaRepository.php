<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\Database;

final readonly class MediaRepository
{
    public function __construct(private Database $db) {}

    public function save(string $name, string $mime, string $bytes): string
    {
        $id = bin2hex(random_bytes(16));
        $this->db->connect()->prepare('INSERT INTO zi_media (id,label,mime,payload) VALUES (?,?,?,?)')
            ->execute([$id, $name, $mime, $bytes]);
        return $id;
    }

    public function page(int $page): array
    {
        $query = $this->db->connect()->prepare('SELECT id,label FROM zi_media ORDER BY created_at DESC,id DESC LIMIT 26 OFFSET ?');
        $query->bindValue(1, ($page - 1) * 25, \PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function find(string $id): array|false
    {
        $query = $this->db->connect()->prepare('SELECT label,mime,payload FROM zi_media WHERE id=?');
        $query->execute([$id]);
        return $query->fetch();
    }
}
