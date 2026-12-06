<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $escape($heading) ?> · Zi</title><link rel="stylesheet" href="/assets/<?= $escape($theme) ?>.css"><?php if ($module === 'Media'): ?><script src="/assets/media.js" defer></script><?php endif ?></head>
<body class="admin"><header class="bar"><strong>Zi <span>Administration</span></strong><a href="/en/">View site ↗</a></header>
<div class="workspace"><aside><nav aria-label="Administration">
<?php foreach (['System' => '/admin/system', 'Blog' => '/admin/blog', 'Media' => '/admin/media'] as $label => $url): ?>
<a href="<?= $url ?>"<?= $module === $label ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach ?></nav></aside><main><h1><?= $escape($heading) ?></h1>
