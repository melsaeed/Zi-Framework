<?php
use Zi\Field;
$heading = 'Media library';
require ZI_ROOT . '/resources/views/admin-start.php';
?>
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
