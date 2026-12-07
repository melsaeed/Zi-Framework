<?php
declare(strict_types=1);

use Modules\Media\LegacyPolicy;
use Zi\{Admin, Config, FileInput, Response, SchemaVerifier};

require dirname(__DIR__) . '/bootstrap.php';

function expectFailure(callable $call, string $detail): void
{
    try {
        $call();
    } catch (RuntimeException|DomainException $error) {
        if (str_contains($error->getMessage(), $detail)) {
            return;
        }
        throw $error;
    }
    throw new LogicException("Expected rejection for $detail");
}

$legacy = new Config(['MEDIA_TYPES'=>'pdf', 'MEDIA_MAX_BYTES'=>'1024']);
$field = require ZI_ROOT . '/modules/Media/fields/file.php';
expectFailure(fn() => LegacyPolicy::check($legacy, $field), 'MEDIA_TYPES');
expectFailure(fn() => LegacyPolicy::check(new Config(['MEDIA_MAX_BYTES'=>'1024']), $field), 'MEDIA_MAX_BYTES');
LegacyPolicy::check($legacy, new FileInput('file', ['application/pdf'=>'pdf'], maxBytes:512));

$contract = (require ZI_ROOT . '/modules/Blog/schema.php')['0001_posts.sql']['zi_blog_posts'];
$columns = $contract['columns'];
$indexes = array_map(static fn($index) => ['unique'=>$index[0],'columns'=>$index[1]], $contract['indexes']);
SchemaVerifier::compare('zi_blog_posts', $contract, $columns, $indexes);
$indexes['blog_locale_slug']['unique'] = false;
expectFailure(fn() => SchemaVerifier::compare('zi_blog_posts', $contract, $columns, $indexes), 'blog_locale_slug');
unset($columns['revision']);
expectFailure(fn() => SchemaVerifier::compare('zi_blog_posts', $contract, $columns, $indexes), 'revision');

$config = new Config(['ADMIN_PASSWORD_HASH'=>password_hash('correct', PASSWORD_BCRYPT, ['cost'=>4])]);
$_SERVER['HTTPS'] = 'on';
$_SERVER['REMOTE_ADDR'] = 'test-' . bin2hex(random_bytes(12));
$_SERVER['PHP_AUTH_USER'] = 'admin';
$_SERVER['PHP_AUTH_PW'] = 'incorrect';
$handler = static fn() => new Response('ok');
for ($i = 0; $i < 10; $i++) {
    if (Admin::handle($config, $handler)->status !== 401) {
        throw new RuntimeException('Unexpected status before throttle threshold');
    }
}
$_SERVER['PHP_AUTH_PW'] = 'correct';
if (Admin::handle($config, $handler)->status !== 429) {
    throw new RuntimeException('Throttle threshold ignored');
}
$_SERVER['REMOTE_ADDR'] .= '-independent';
if (Admin::handle($config, $handler)->status !== 200) {
    throw new RuntimeException('Independent peer was blocked');
}
echo "PASS upload upgrade checks, schema contract drift, admin throttling and peer isolation\n";
