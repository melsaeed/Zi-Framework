<?php
$title = $post['title'];
$path = "/$locale/blog/" . $post['slug'];
require __DIR__ . '/header.php';
?>
<a href="/<?= $escape($locale) ?>/blog"><?= $escape($copy['blog']) ?></a>
<article><h1><?= $escape($title) ?></h1><time><?= $escape(substr($post['published_at'],0,10)) ?></time>
<?php if ($post['summary'] !== ''): ?><p class="lead"><?= $escape($post['summary']) ?></p><?php endif ?>
<?php foreach (preg_split('/\R\s*\R/u', $post['body']) as $paragraph): ?>
<p><?= nl2br($escape($paragraph), false) ?></p><?php endforeach ?></article></main></body></html>
