<?php
declare(strict_types=1);

namespace Modules\Blog;

use PDO;
use Zi\App;

final readonly class Posts
{
    public const STATES = ['draft', 'published', 'trash'];
    public const LIMIT = 20;

    public function __construct(private PDO $db) {}

    public static function fields(array $input): array
    {
        $values = [];
        foreach (['locale','slug','title','summary','body','status'] as $key) {
            $values[$key] = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        }
        return $values;
    }

    public static function problems(array $post): array
    {
        $errors = [];
        if (!isset(App::LOCALES[$post['locale']])) {
            $errors['locale'] = 'Choose a supported language.';
        }
        if (!in_array($post['status'], self::STATES, true)) {
            $errors['status'] = 'Choose draft, published or trash.';
        }
        if (strlen($post['slug']) > 160 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $post['slug'])) {
            $errors['slug'] = 'Use up to 160 lowercase letters, digits and hyphens.';
        }
        if (!preg_match('/^.{1,200}$/usD', $post['title'])) {
            $errors['title'] = 'Enter a title of up to 200 characters.';
        }
        if (!preg_match('/^.{0,500}$/usD', $post['summary'])) {
            $errors['summary'] = 'Use up to 500 characters.';
        }
        if (strlen($post['body']) > 1000000 || !preg_match('//u', $post['body'])
            || ($post['status'] === 'published' && $post['body'] === '')) {
            $errors['body'] = 'Published posts need a body. Use UTF-8 text up to 1 MB.';
        }
        return $errors;
    }

    public function page(int $page, string $locale = '', string $status = '', string $search = ''): array
    {
        $criteria = [];
        $params = [];
        foreach (['locale' => $locale, 'status' => $status] as $column => $value) {
            if ($value !== '') {
                $criteria[] = "$column=?";
                $params[] = $value;
            }
        }
        if ($search !== '') {
            $criteria[] = "title LIKE ? ESCAPE '!'";
            $params[] = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        $where = $criteria ? ' WHERE ' . implode(' AND ', $criteria) : '';
        $order = $status === 'published' ? 'published_at' : 'updated_at';
        $offset = (max(1, min(1000000, $page)) - 1) * self::LIMIT;
        $q = $this->db->prepare("SELECT id,locale,slug,title,summary,status,published_at,revision FROM zi_blog_posts$where
            ORDER BY $order DESC,id DESC LIMIT " . (self::LIMIT + 1) . " OFFSET $offset");
        $q->execute($params);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function changeStatus(array $selected, string $action): bool
    {
        [$target, $condition] = match ($action) {
            'trash' => ['trash', "status IN ('draft','published')"],
            'restore' => ['draft', "status='trash'"],
        };
        $update = $this->db->prepare("UPDATE zi_blog_posts SET status=?,updated_at=?,revision=revision+1
            WHERE id=? AND revision=? AND $condition");
        ksort($selected);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            foreach ($selected as $id => $revision) {
                $update->execute([$target, $now, $id, $revision]);
                if ($update->rowCount() !== 1) {
                    $this->db->rollBack();
                    return false;
                }
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function find(string $id): array|false
    {
        $q = $this->db->prepare('SELECT * FROM zi_blog_posts WHERE id=?');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    public function published(string $locale, string $slug): array|false
    {
        $q = $this->db->prepare("SELECT title,slug,summary,body,published_at FROM zi_blog_posts WHERE locale=? AND slug=? AND status='published'");
        $q->execute([$locale, $slug]);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    public function save(array $p, string $id, int $revision): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $date = $p['status'] === 'published' ? $now : null;
        $args = [$p['locale'], $p['slug'], $p['title'], $p['summary'], $p['body'], $p['status']];
        if ($revision === 0) {
            return $this->db->prepare('INSERT INTO zi_blog_posts
                (locale,slug,title,summary,body,status,published_at,updated_at,id,revision) VALUES (?,?,?,?,?,?,?,?,?,1)')
                ->execute([...$args, $date, $now, $id]);
        }
        $q = $this->db->prepare('UPDATE zi_blog_posts SET locale=?,slug=?,title=?,summary=?,body=?,status=?,
            published_at=COALESCE(published_at,?),updated_at=?,revision=revision+1 WHERE id=? AND revision=?');
        $q->execute([...$args, $date, $now, $id, $revision]);
        return $q->rowCount() === 1;
    }
}
