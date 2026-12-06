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
