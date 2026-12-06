<?php
declare(strict_types=1);

use Zi\FileInput;

return new FileInput('file', [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'application/pdf' => 'pdf',
    'text/plain' => 'txt',
], maxBytes: 5242880, imageMode: 'fit', imageWidth: 1600, imageHeight: 1200);
