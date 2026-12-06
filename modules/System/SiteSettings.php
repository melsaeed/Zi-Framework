<?php
declare(strict_types=1);

namespace Modules\System;

use PDO;

final readonly class SiteSettings
{
    public function __construct(private PDO $db) {}

    public function get(string $locale): array
    {
        $query = $this->db->prepare('SELECT title, description, revision FROM zi_site_settings WHERE locale=?');
        $query->execute([$locale]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: ['title' => '', 'description' => '', 'revision' => 0];
    }

    public function save(string $locale, string $title, string $description, int $revision): bool
    {
        if ($revision === 0) {
            try {
                return $this->db->prepare('INSERT INTO zi_site_settings (locale,title,description,revision) VALUES (?,?,?,1)')
                    ->execute([$locale, $title, $description]);
            } catch (\PDOException $error) {
                if ($error->getCode() !== '23000') {
                    throw $error;
                }
                return false;
            }
        }
        $query = $this->db->prepare('UPDATE zi_site_settings SET title=?,description=?,revision=revision+1 WHERE locale=? AND revision=?');
        $query->execute([$title, $description, $locale, $revision]);
        return $query->rowCount() === 1;
    }
}
