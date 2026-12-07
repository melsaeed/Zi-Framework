<?php
declare(strict_types=1);

return ['0001_media.sql' => ['zi_media' => [
    'columns' => [
        'id' => 'char(32)',
        'label' => 'varchar(190)',
        'mime' => 'varchar(80)',
        'payload' => 'mediumblob',
        'created_at' => 'timestamp',
    ],
    'indexes' => [
        'PRIMARY' => [true, ['id']],
        'media_recent' => [false, ['created_at', 'id']],
    ],
    'timestamps' => ['created_at'=>true],
]]];
