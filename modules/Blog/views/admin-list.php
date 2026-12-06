<?php
use Zi\Field;
$heading = 'Blog posts';
require ZI_ROOT . '/resources/views/admin-start.php';
?>
<a class="action" href="/admin/blog/new">New post</a>
<form method="get" class="panel"><div class="grid">
<?= Field::render('search','q','Search titles',['value'=>$search]) ?>
<?= Field::render('select','status','Status',['value'=>$status,'choices'=>[''=>'All','draft'=>'Draft','published'=>'Published','trash'=>'Trash']]) ?>
</div><div class="actions"><button>Filter</button><a href="/admin/blog">Reset</a></div></form>
<section class="panel"><h2>Posts</h2>
<?php if (!$items): ?><p>No posts found.</p><?php endif ?>
<ul class="files"><?php foreach ($items as $item): ?>
<li><a href="/admin/blog/edit/<?= $escape($item['id']) ?>"><?= $escape($item['title']) ?></a>
 · <?= $escape($item['locale']) ?> · <?= $escape($item['status']) ?></li>
<?php endforeach ?></ul>
<nav class="actions" aria-label="Blog pages">
<?php foreach (['Previous'=>$page-1,'Next'=>$page+1] as $label=>$target):
    if ($target < 1 || ($target > $page && !$next)) { continue; } ?>
<a href="?<?= $escape(http_build_query(['page'=>$target,'q'=>$search,'status'=>$status])) ?>"><?= $label ?></a>
<?php endforeach ?></nav></section></main></div></body></html>
