<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Media library · Zi</title><link rel="stylesheet" href="/assets/<?= $escape($theme) ?>.css">
<script src="/assets/media.js" defer></script></head><body><main><h1>Media library</h1>
<form method="post" enctype="multipart/form-data" action="/admin/media">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
<label>Upload a file <input type="file" name="file" required></label><button>Upload</button>
</form><ul>
<?php foreach (array_slice($items, 0, 25) as $item): ?>
<li><a href="/admin/media/file?id=<?= rawurlencode($item['id']) ?>"><?= htmlspecialchars($item['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></li>
<?php endforeach ?></ul><nav>
<?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Previous</a><?php endif ?>
<?php if (count($items) > 25): ?><a href="?page=<?= $page + 1 ?>">Next</a><?php endif ?>
</nav></main></body></html>
