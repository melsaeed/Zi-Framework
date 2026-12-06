<?php
declare(strict_types=1);

use Zi\{App, Config, Database};

require dirname(__DIR__) . '/bootstrap.php';

// Exercise the HTTP handlers with an isolated PDO fixture. Production migrations run in tests/mysql.php.
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE zi_site_settings (locale TEXT PRIMARY KEY,title TEXT,description TEXT,revision INTEGER)');
$pdo->exec('CREATE TABLE zi_blog_posts (id TEXT PRIMARY KEY,locale TEXT,slug TEXT,title TEXT,summary TEXT,body TEXT,
    status TEXT,revision INTEGER,published_at TEXT,updated_at TEXT,UNIQUE(locale,slug))');
$app = new App(new Config(['APP_URL'=>'https://fixture.example','ADMIN_PASSWORD_HASH'=>password_hash('test',PASSWORD_DEFAULT),
    'MEDIA_ADMIN_HASH'=>'','DB_NAME'=>'fixture']));
(new ReflectionProperty(Database::class,'connection'))->setValue($app->db,$pdo);
$route = $app->router->dispatch(...);
$check = static function (bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
};
$tokenFrom = static function (string $html): string {
    if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$html,$m)) { throw new RuntimeException('Missing token'); }
    return $m[1];
};
$_SERVER['HTTPS'] = 'on';
$check($route('GET','/admin/system')->status === 401,'settings authentication');
$check($route('GET','/admin/blog/new')->status === 401,'editor authentication');
$_SERVER['PHP_AUTH_USER'] = 'admin';
$_SERVER['PHP_AUTH_PW'] = 'test';
$token = $tokenFrom($route('GET','/admin/system')->body);
$_POST = ['title'=>'Site settings test','description'=>'About this site','revision'=>'0'];
$check($route('POST','/admin/system')->status === 403,'settings CSRF');
$_POST['csrf'] = $token;
$check($route('POST','/admin/system')->status === 303,'settings save');
$check($route('POST','/admin/system')->status === 409,'settings concurrent create');
$check(str_contains($route('GET','/en/')->body,'About this site'),'settings read on frontend');
$check(!str_contains($route('GET','/ar/')->body,'About this site'),'settings isolated by locale');
$_POST = ['title'=>'A post','summary'=>'Summary','slug'=>'a-post','locale'=>'en','status'=>'draft',
    'body'=>"Text <example>\n\nNext paragraph",'revision'=>'0','csrf'=>$token];
$check($route('POST','/admin/blog/new')->status === 303,'create draft');
$id = $pdo->query('SELECT id FROM zi_blog_posts')->fetchColumn();
$edit = "/admin/blog/edit/$id";
$check($route('GET','/en/blog/a-post')->status === 404,'draft hidden');
$check(!str_contains($route('GET','/en/blog')->body,'A post'),'draft omitted from index');
$check($route('POST','/admin/blog/new')->status === 422,'localized slug collision');
$_POST['revision'] = '1';
$_POST['status'] = 'published';
$check($route('POST',$edit)->status === 303,'publish');
$check($route('POST',$edit)->status === 409,'stale editor');
$html = $route('GET','/en/blog/a-post')->body;
$check(str_contains($html,'Text &lt;example&gt;') && str_contains($html,'Next paragraph'),'escaped article');
$check(str_contains($route('GET','/en/blog')->body,'A post'),'published index');
$check($route('GET','/ar/blog/a-post')->status === 404,'language isolation');
$_POST['revision'] = '2';
$_POST['status'] = 'trash';
$check($route('POST',$edit)->status === 303 && $route('GET','/en/blog/a-post')->status === 404,'trash visibility');
$_POST['revision'] = '3';
$_POST['status'] = 'draft';
$check($route('POST',$edit)->status === 303,'restore draft');
$_GET = ['status'=>'draft','q'=>'A post'];
$check(str_contains($route('GET','/admin/blog')->body, $edit),'admin filters');
$_POST['csrf'] = '';
$check($route('POST',$edit)->status === 403,'editor CSRF');
$repo = new \Modules\Blog\Posts($pdo);
$first = str_repeat('1',32);
$second = str_repeat('2',32);
$article = $repo::fields(['title'=>'Bulk sample','body'=>'Article','status'=>'published','slug'=>'bulk','locale'=>'ar']);
$repo->save($article,$first,0);
$article['locale'] = 'en';
$repo->save($article,$second,0);
$_GET = ['status'=>'published','language'=>'ar','q'=>'Bulk'];
$list = $route('GET','/admin/blog')->body;
$check(str_contains($list, "selected[$first]") && !str_contains($list, "selected[$second]"),'combined filters');
$_POST = ['action'=>'trash','selected'=>[$first=>'1',$second=>'2'],'csrf'=>$token];
$bulk = '/admin/blog/bulk';
$check($route('POST',$bulk)->status === 409 && $repo->published('ar','bulk') !== false,'stale batch rolls back first update');
$_POST['selected'][$second] = '1';
$_POST['csrf'] = '';
$check($route('POST',$bulk)->status === 403,'bulk CSRF');
$_POST['csrf'] = $token;
$result = $route('POST',$bulk);
$check($result->status === 303 && str_contains($result->headers['Location'],'language=ar'),'filter preserved');
$check(!$repo->published('ar','bulk') && !$repo->published('en','bulk'),'all selected withdrawn');
$_POST = ['action'=>'restore','selected'=>[$first=>'2',$second=>'2'],'csrf'=>$token];
$check($route('POST',$bulk)->status === 303 && $repo->find($first)['status'] === 'draft'
    && $repo->find($second)['status'] === 'draft','restore to private drafts');
$_POST['selected'] = [$first=>'3'];
$check($route('POST',$bulk)->status === 409,'restore requires trashed state');
$_POST['selected'] = [];
$check($route('POST',$bulk)->status === 422,'empty selection rejected');
$feed = static function (string $locale) use ($route, $check): SimpleXMLElement {
    $response = $route('GET', "/$locale/blog/feed.xml");
    $check($response->status === 200 && str_starts_with($response->headers['Content-Type'], 'application/rss+xml'), 'feed MIME type');
    return simplexml_load_string($response->body, SimpleXMLElement::class, LIBXML_NONET);
};
$check(count($feed('ar')->channel->item) === 0 && count($feed('en')->channel->item) === 0,'drafts absent from feeds');
$article['title'] = 'News & updates';
$article['summary'] = 'A < B & C';
$repo->save($article,$second,3);
$item = $feed('en')->channel->item[0];
$check((string) $item->title === 'News & updates' && (string) $item->guid === $second
    && html_entity_decode((string) $item->description) === $article['summary'], 'feed content and stable identifier');
$check(count($feed('ar')->channel->item) === 0,'feed locale isolation');
$article['slug'] = 'renamed';
$repo->save($article,$second,4);
$item = $feed('en')->channel->item[0];
$check((string) $item->guid === $second && str_ends_with((string) $item->link,'/renamed'),'feed URL after rename');
$repo->changeStatus([$second=>5],'trash');
$check(count($feed('en')->channel->item) === 0,'trashed post absent from feed');
for ($i = 1; $i <= 21; $i++) {
    $article['slug'] = "item-$i";
    $repo->save($article,bin2hex(random_bytes(16)),0);
}
$check(count($feed('en')->channel->item) === 20,'feed item limit');
$app->cache->clear();
session_start();
session_destroy();
echo "PASS system settings, CSRF, locale isolation, draft, publish, stale saves, trash, restore, search and transactional bulk actions\n";
