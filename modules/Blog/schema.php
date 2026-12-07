<?php
declare(strict_types=1);

return ['0001_posts.sql' => ['zi_blog_posts' => [
    'columns' => [
        'id' => 'char(32)',
        'locale' => 'varchar(12)',
        'slug' => 'varchar(160)',
        'title' => 'varchar(200)',
        'summary' => 'varchar(500)',
        'body' => 'mediumtext',
        'status' => 'varchar(12)',
        'revision' => 'int unsigned',
        'published_at' => 'datetime?',
        'updated_at' => 'datetime',
    ],
    'indexes' => [
        'PRIMARY' => [true, ['id']],
        'blog_locale_slug' => [true, ['locale', 'slug']],
        'blog_public' => [false, ['locale', 'status', 'published_at', 'id']],
        'blog_recent' => [false, ['updated_at', 'id']],
    ],
]]];
