<?php use Zi\Field; ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Media library · Zi</title><link rel="stylesheet" href="/assets/<?= $escape($theme) ?>.css">
<script src="/assets/media.js" defer></script></head><body class="admin">
<header class="bar"><strong>Zi <span>Administration</span></strong><a href="/en/">View site ↗</a></header>
<div class="workspace"><aside><nav aria-label="Administration"><a aria-current="page" href="/admin/media">Media library</a></nav></aside>
<main><h1>Media library</h1>
<section class="panel"><h2>Upload</h2>
<form method="post" enctype="multipart/form-data" action="/admin/media" data-upload>
<input type="hidden" name="csrf" value="<?= $escape($token) ?>">
<?= Field::render('file', 'file', 'Choose a file', ['required' => true, 'accept' => implode(',', array_keys($types)),
    'help' => 'Uploads when selected. Allowed formats: ' . strtoupper(implode(', ', $types))]) ?>
<div class="actions"><button>Upload</button><progress hidden aria-label="Upload progress" max="100"></progress>
<output aria-live="polite"></output></div></form></section>
<section class="panel"><h2>Saved files</h2>
<?php if (!$items): ?><p>No files on this page.</p><?php endif ?>
<ul class="files"><?php foreach (array_slice($items, 0, 25) as $item): ?>
<li><a href="/admin/media/file?id=<?= rawurlencode($item['id']) ?>"><?= $escape($item['label']) ?></a></li>
<?php endforeach ?></ul><nav class="actions" aria-label="Media pages">
<?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Previous</a><?php endif ?>
<?php if (count($items) > 25): ?><a href="?page=<?= $page + 1 ?>">Next</a><?php endif ?>
</nav></section></main></div></body></html>
