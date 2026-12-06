<?php
declare(strict_types=1);

use Zi\{App, Cache, Config, Response, Router, View};

require dirname(__DIR__) . '/bootstrap.php';

function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

$config = new Config(['APP_URL' => 'https://zi.example', 'APP_THEME' => 'midnight', 'MEDIA_ADMIN_HASH' => '']);
$app = new App($config);
$get = fn(string $path) => $app->router->dispatch('GET', $path);
check($get('/')->headers['Location'] === '/en/', 'default locale redirect');
$ar = $get('/ar/');
check($ar->status === 200 && str_contains($ar->body, 'dir="rtl"'), 'Arabic RTL rendering');
check(str_contains($ar->body, 'midnight.css') && str_contains($ar->body, 'https://zi.example/ar/'), 'active theme and canonical URL');
check(str_contains($get('/en/')->body, 'dir="ltr"'), 'English rendered independently');
check(str_contains($get('/sitemap.xml')->body, 'https://zi.example/ar/'), 'localized sitemap');
check($get('/missing')->status === 404, 'unknown route');
check($app->router->dispatch('POST', '/en/')->status === 405, 'method rejection');
check($app->router->dispatch('HEAD', '/en/')->status === 200, 'HEAD routing');
check($get('/admin/media')->status === 404, 'disabled media library');
try {
    (new View($config))->render('Home', '../bootstrap', 'en');
    throw new RuntimeException('Unexpected template resolution');
} catch (InvalidArgumentException) {
    check(true, 'view path validation');
}
$directory = sys_get_temp_dir() . '/zi-test-' . bin2hex(random_bytes(8));
$cache = new Cache($directory);
try {
    check($cache->remember('key', 30, fn() => 'first') === 'first', 'cache fill');
    check($cache->remember('key', 30, fn() => 'second') === 'first', 'cache hit');
    $cache->clear();
    check($cache->remember('key', 30, fn() => 'second') === 'second', 'cache invalidation');
    $cache->remember('overlap', 60, function () use ($cache) {
        $cache->clear();
        $cache->remember('overlap', 60, fn() => 'new release');
        return 'old release';
    });
    check($cache->remember('overlap', 60, fn() => 'miss') === 'new release', 'late writer cannot overwrite new release');
} finally {
    $cache->clear();
    unlink($directory . '/generation');
    rmdir($directory);
}
$router = new Router();
$router->add('GET', '/articles/{slug}', fn(string $slug) => new Response($slug));
$router->add('GET', '/articles/new', fn() => new Response('form'));
check($router->dispatch('GET', '/articles/first-post')->body === 'first-post', 'slug routing');
check($router->dispatch('GET', '/articles/new')->body === 'form', 'exact route precedence');
check($router->dispatch('GET', '/articles/a%2Fb')->status === 404, 'encoded separator rejection');
$source = tempnam(sys_get_temp_dir(), 'zi-image');
try {
    imagepng(imagecreatetruecolor(80, 40), $source);
    foreach (['fit' => [20, 10], 'crop' => [20, 20]] as $mode => $expected) {
        $processor = new \Modules\Media\ImageProcessor(new \Zi\FileInput('photo', ['image/png' => 'png'],
            imageMode: $mode, imageWidth: 20, imageHeight: 20));
        $size = getimagesizefromstring($processor->render($source));
        check([$size[0], $size[1]] === $expected && $size['mime'] === 'image/webp', "WebP $mode");
    }
} finally {
    unlink($source);
}

$scripts = ['Catalog/001.sql' => 'first', 'Catalog/002.sql' => 'second'];
$history = ['Catalog/002.sql' => hash('sha256', 'second')];
check(\Zi\MigrationPlan::pending($scripts, $history) === ['Catalog/001.sql' => 'first'], 'migration order and applied entries');
foreach (['Catalog/003.sql' => 'missing', 'Catalog/002.sql' => 'changed'] as $name => $reason) {
    try {
        \Zi\MigrationPlan::pending($scripts, [$name => hash('sha256', 'older')]);
        throw new LogicException("Expected $reason migration rejection");
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), $reason), "preflight rejects $reason migration");
    }
}

$ui = new App(new Config(['APP_THEME' => 'paper', 'ADMIN_THEME' => 'midnight']));
foreach (['en' => 'ltr', 'ar' => 'rtl'] as $lang => $dir) {
    $gallery = $ui->router->dispatch('GET', "/$lang/controls");
    check($gallery->status === 200 && str_contains($gallery->body, "dir=\"$dir\"")
        && str_contains($gallery->body, 'paper.css'), "frontend controls $lang");
}
$library = $ui->view->render('Media', 'library', 'en', ['page' => 1, 'items' => [], 'token' => 'test',
    'input' => new \Zi\FileInput('file', ['image/jpeg' => 'jpg'])], admin: true);
check(str_contains($library, 'midnight.css') && str_contains($library, 'accept="image/jpeg"')
    && str_contains($library, 'data-upload'), 'independent admin theme and configured uploader');
foreach (['+971 50 123 4567', '001-202-555-0123 ext. 8', '٠١٠١٢٣٤٥٦٧٨', '*123#', '01234'] as $phone) {
    $control = \Zi\Field::render('tel', 'phone', 'Phone', ['value' => $phone]);
    check(str_contains($control, 'value="' . $phone . '"') && !str_contains($control, 'pattern='), "preserve phone $phone");
}
$field = \Zi\Field::render('textarea', 'note', '<label>', ['value' => '</textarea>', 'help' => 'Hint', 'error' => 'Error']);
check(str_contains($field, '&lt;/textarea&gt;') && str_contains($field, '&lt;label&gt;')
    && str_contains($field, 'aria-describedby="note-help note-error"') && str_contains($field, 'aria-invalid="true"'),
    'escaped field content and accessible validation');

$pdf = new \Zi\FileInput('invoice', ['application/pdf' => 'pdf']);
$text = new \Zi\FileInput('notes', ['text/plain' => 'txt']);
$sample = tempnam(sys_get_temp_dir(), 'zi-field');
try {
    file_put_contents($sample, "Ordinary text named by a client as invoice.pdf.\n");
    check($text->detect($sample) === 'text/plain', 'text upload accepted by notes field');
    try {
        $pdf->detect($sample);
        throw new LogicException('Invoice field accepted plain text');
    } catch (DomainException) {
        check(true, 'same content rejected by PDF-only field');
    }
    file_put_contents($sample, "%PDF-1.7\n%%EOF\n");
    check($pdf->detect($sample) === 'application/pdf', 'PDF detected from content');
    check(str_contains($pdf->render('Invoice', ['accept'=>'*/*']), 'accept="application/pdf"'), 'rendered picker matches enforced file types');
} finally {
    unlink($sample);
}

$small = new \Zi\FileInput('avatar', ['image/png' => 'png'], maxBytes: 100);
$large = new \Zi\FileInput('banner', ['image/png' => 'png'], maxBytes: 200);
$small->checkSize(100);
$large->checkSize(101);
try {
    $small->checkSize(101);
    throw new LogicException('Expected field-specific size rejection');
} catch (DomainException) {
    check(true, 'different inputs enforce independent byte limits, including exact boundary');
}
