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
$pdo->exec('CREATE TABLE zi_media (id CHAR(32) PRIMARY KEY) ENGINE=InnoDB');
try {
    $migrator->update(static fn() => null);
    throw new LogicException('Incomplete restored schema was accepted');
} catch (RuntimeException $error) {
    if (!str_contains($error->getMessage(), 'zi_media.label')
        || (int) $pdo->query('SELECT COUNT(*) FROM zi_migrations')->fetchColumn() !== 0) {
        throw $error;
    }
}
$pdo->exec('DROP TABLE zi_media');
foreach ([1, 2] as $run) {
    $migrator->update(static fn() => null);
}
$media = new MediaRepository($db);
$id = $media->save('sample.txt', 'text/plain', 'hello');
if (count($media->page(1)) !== 1 || $media->find($id)['payload'] !== 'hello'
    || (int) $pdo->query('SELECT COUNT(*) FROM zi_migrations')->fetchColumn() !== 3) {
    throw new RuntimeException('MySQL integration failed');
}
echo "PASS migration replay and media round trip\n";

$settings = new \Modules\System\SiteSettings($pdo);
$posts = new \Modules\Blog\Posts($pdo);
$data = $posts::fields(['locale'=>'ar','slug'=>'first','title'=>'أول مقال','body'=>'محتوى المقال','status'=>'published']);
if (!$settings->save('ar', 'الموقع', '', 0) || $settings->get('ar')['title'] !== 'الموقع'
    || !$posts->save($data, bin2hex(random_bytes(16)), 0) || $posts->published('ar','first')['title'] !== 'أول مقال') {
    throw new RuntimeException('Publishing integration failed');
}
echo "PASS MySQL settings and blog article round trip\n";

$pdo->exec('ALTER TABLE zi_blog_posts DROP INDEX blog_locale_slug');
try {
    $migrator->update(static fn() => null);
    throw new LogicException('Missing uniqueness constraint was accepted');
} catch (RuntimeException $error) {
    if (!str_contains($error->getMessage(), 'blog_locale_slug')) {
        throw $error;
    }
} finally {
    $pdo->exec('ALTER TABLE zi_blog_posts ADD UNIQUE KEY blog_locale_slug (locale,slug)');
}
echo "PASS restored schema and recorded index drift rejection\n";
