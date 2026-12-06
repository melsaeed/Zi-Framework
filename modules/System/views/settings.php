<?php
use Zi\Field;
$heading = 'System settings';
require ZI_ROOT . '/resources/views/admin-start.php';
?>
<nav class="actions" aria-label="Settings language">
<?php foreach (['en' => 'English', 'ar' => 'العربية'] as $key => $text): ?>
<a href="?locale=<?= $key ?>" <?= $key === $selected ? 'aria-current="page"' : '' ?>><?= $text ?></a>
<?php endforeach ?></nav>
<form method="post" class="panel" action="?locale=<?= $escape($selected) ?>">
<h2>Homepage · <?= $escape($selected) ?></h2><p>Leave a field empty to use its theme default.</p>
<?php if ($error): ?><p role="alert"><?= $escape($error) ?></p><?php endif ?>
<input type="hidden" name="csrf" value="<?= $escape($token) ?>"><input type="hidden" name="revision" value="<?= (int) $site['revision'] ?>">
<?= Field::render('text','title','Site title',['value' => $site['title']]) ?>
<?= Field::render('textarea','description','Site description',['value' => $site['description']]) ?>
<div class="actions"><button>Save settings</button></div></form></main></div></body></html>
