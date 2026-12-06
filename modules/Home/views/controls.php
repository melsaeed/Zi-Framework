<?php use Zi\Field; ?>
<!doctype html><html lang="<?= $escape($locale) ?>" dir="<?= \Zi\App::LOCALES[$locale] ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $escape($copy['controls']) ?> · Zi</title>
<link rel="canonical" href="<?= $escape("$origin/$locale/controls") ?>">
<?php foreach (array_keys(\Zi\App::LOCALES) as $lang): ?>
<link rel="alternate" hreflang="<?= $escape($lang) ?>" href="<?= $escape("$origin/$lang/controls") ?>">
<?php endforeach ?>
<link rel="stylesheet" href="/assets/<?= $escape($theme) ?>.css"></head><body>
<header class="bar"><strong>Zi <span>Framework</span></strong><a href="/<?= $escape($locale) ?>/"><?= $escape($copy['home']) ?></a></header>
<main><h1><?= $escape($copy['controls']) ?></h1><p><?= $escape($copy['demo']) ?></p>
<section class="panel"><h2><?= $escape($copy['contact']) ?></h2><div class="grid">
<?= Field::render('text', 'name', $copy['name']) ?>
<?= Field::render('tel', 'phone', $copy['phone'], ['help' => $copy['phone_help']]) ?>
<?= Field::render('email', 'email', $copy['email']) ?>
</div></section>
<section class="panel"><h2><?= $escape($copy['details']) ?></h2><div class="grid">
<?= Field::render('date', 'date', $copy['date']) ?>
<?= Field::render('time', 'time', $copy['time']) ?>
<?= Field::render('select', 'language', $copy['language'], ['value' => $locale, 'choices' => ['en' => 'English', 'ar' => 'العربية']]) ?>
<?= Field::render('number', 'quantity', $copy['quantity']) ?>
<?= Field::render('textarea', 'notes', $copy['notes']) ?>
<?= (new \Zi\FileInput('attachment', ['application/pdf' => 'pdf', 'text/plain' => 'txt']))->render($copy['attachment']) ?>
<?= Field::render('checkbox', 'updates', $copy['updates']) ?>
</div></section></main></body></html>
