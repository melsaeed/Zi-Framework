<?php
$title = $copy['blog'];
$path = "/$locale/blog" . ($page > 1 ? "?page=$page" : '');
require __DIR__ . '/header.php';
?>
<h1><?= $escape($title) ?></h1>
<a href="/<?= $escape($locale) ?>/blog/feed.xml"><?= $escape($copy['feed']) ?></a>
<?php if (!$items): ?><p><?= $escape($copy['empty']) ?></p><?php endif ?>
<?php foreach ($items as $item): ?><article class="panel">
<h2><a href="/<?= $escape($locale) ?>/blog/<?= $escape($item['slug']) ?>"><?= $escape($item['title']) ?></a></h2>
<p><?= $escape($item['summary']) ?></p><time><?= $escape(substr($item['published_at'],0,10)) ?></time></article>
<?php endforeach ?>
<nav class="actions"><?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>"><?= $escape($copy['previous']) ?></a><?php endif ?>
<?php if ($next): ?><a href="?page=<?= $page+1 ?>"><?= $escape($copy['next']) ?></a><?php endif ?></nav></main></body></html>
