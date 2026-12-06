<?php
use Zi\Field;
$heading = 'Blog posts';
$filters = ['page'=>$page, 'q'=>$search, 'status'=>$status, 'language'=>$language];
require ZI_ROOT . '/resources/views/admin-start.php';
?>
<a class="action" href="/admin/blog/new">New post</a>
<form method="get" class="panel"><div class="grid">
<?= Field::render('search','q','Search titles',['value'=>$search]) ?>
<?= Field::render('select','language','Language',['value'=>$language,'choices'=>[''=>'All languages','en'=>'English','ar'=>'العربية']]) ?>
<?= Field::render('select','status','Status',['value'=>$status,'choices'=>[''=>'All','draft'=>'Draft','published'=>'Published','trash'=>'Trash']]) ?>
</div><div class="actions"><button>Filter</button><a href="/admin/blog">Reset</a></div></form>
<section class="panel"><h2>Posts</h2>
<?php if (!$items): ?><p>No posts found.</p><?php endif ?>
<?php if ($items): ?>
<form method="post" action="/admin/blog/bulk?<?= $escape(http_build_query($filters)) ?>" data-post-selection>
<input type="hidden" name="csrf" value="<?= $escape($token) ?>">
<label hidden data-select-all><input type="checkbox"> Select all posts on this page</label>
<ul class="files"><?php foreach ($items as $item): ?>
<li><input type="checkbox" name="selected[<?= $escape($item['id']) ?>]" value="<?= (int) $item['revision'] ?>"
    aria-label="Select <?= $escape($item['title']) ?>"> <a href="/admin/blog/edit/<?= $escape($item['id']) ?>"><?= $escape($item['title']) ?></a>
 · <?= $escape($item['locale']) ?> · <?= $escape($item['status']) ?></li>
<?php endforeach ?></ul>
<div class="actions"><button name="action" value="trash">Move selected to Trash</button>
<button name="action" value="restore">Restore selected as drafts</button></div></form>
<script src="/assets/blog-selection.js" defer></script>
<?php endif ?>
<nav class="actions" aria-label="Blog pages">
<?php foreach (['Previous'=>$page-1,'Next'=>$page+1] as $label=>$target):
    if ($target < 1 || ($target > $page && !$next)) { continue; } ?>
<a href="?<?= $escape(http_build_query(['page'=>$target] + $filters)) ?>"><?= $label ?></a>
<?php endforeach ?></nav></section></main></div></body></html>
