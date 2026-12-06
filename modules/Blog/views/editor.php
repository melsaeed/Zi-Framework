<?php
use Zi\Field;
$heading = $id ? 'Edit post' : 'New post';
require ZI_ROOT . '/resources/views/admin-start.php';
?>
<form method="post" class="panel">
<input type="hidden" name="csrf" value="<?= $escape($token) ?>">
<input type="hidden" name="revision" value="<?= (int) $post['revision'] ?>">
<?php foreach (['title'=>['text','Title'], 'locale'=>['select','Language'], 'slug'=>['text','URL slug'],
    'summary'=>['textarea','Summary'], 'body'=>['textarea','Article text'], 'status'=>['select','Status']] as $key => [$type,$label]):
    $options = ['value' => $post[$key], 'error' => $errors[$key] ?? '', 'required' => in_array($key, ['title','slug'], true)];
    if ($key === 'locale') { $options['choices'] = ['en'=>'English','ar'=>'العربية']; }
    if ($key === 'status') { $options['choices'] = ['draft'=>'Draft','published'=>'Published','trash'=>'Trash']; }
    echo Field::render($type, $key, $label, $options);
endforeach ?>
<div class="actions"><button>Save post</button><a href="/admin/blog">Back to posts</a></div>
</form></main></div></body></html>
