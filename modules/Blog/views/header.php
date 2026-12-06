<!doctype html><html lang="<?= $escape($locale) ?>" dir="<?= \Zi\App::LOCALES[$locale] ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $escape($title) ?></title><link rel="canonical" href="<?= $escape($origin . $path) ?>">
<?php if (!empty($post['summary'])): ?><meta name="description" content="<?= $escape($post['summary']) ?>"><?php endif ?>
<link rel="alternate" type="application/rss+xml" title="<?= $escape($copy['feed']) ?>" href="<?= $escape("$origin/$locale/blog/feed.xml") ?>">
<link rel="stylesheet" href="/assets/<?= $escape($theme) ?>.css"></head>
<body><header class="bar"><strong>Zi <span><?= $escape($copy['blog']) ?></span></strong>
<a href="/<?= $escape($locale) ?>/"><?= $escape($copy['home']) ?></a></header><main>
