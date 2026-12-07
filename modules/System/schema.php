<?php
declare(strict_types=1);

return ['0001_site.sql' => ['zi_site_settings' => [
    'columns' => [
        'locale' => 'varchar(12)',
        'title' => 'varchar(160)',
        'description' => 'varchar(500)',
        'revision' => 'int unsigned',
    ],
    'indexes' => [
        'PRIMARY' => [true, ['locale']],
    ],
]]];
