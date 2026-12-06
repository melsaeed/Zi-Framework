<!doctype html>
<html lang="<?= $escape($locale) ?>" dir="<?= \Zi\App::LOCALES[$locale] ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $escape($copy['title']) ?> · Brightery</title>
<meta name="description" content="<?= $escape($copy['description']) ?>">
<link rel="canonical" href="<?= $escape("$origin/$locale/") ?>">
<?php foreach (array_keys(\Zi\App::LOCALES) as $language): ?>
<link rel="alternate" hreflang="<?= $language ?>" href="<?= $escape("$origin/$language/") ?>">
<?php endforeach ?>
<link rel="stylesheet" href="/assets/<?= $escape($theme) ?>.css">
</head>
<body><header class="bar"><strong>Zi <span>Brightery</span></strong><nav aria-label="<?= $escape($copy['language']) ?>"><a href="/en/" lang="en">English</a> · <a href="/ar/" lang="ar">العربية</a></nav></header><main><h1><?= $escape($copy['title']) ?></h1>
<p class="lead"><?= $escape($copy['description']) ?></p>
<div class="actions"><a class="action" href="/<?= $escape($locale) ?>/controls"><?= $escape($copy['controls']) ?></a></div></main></body></html>
