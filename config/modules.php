<?php
declare(strict_types=1);

// Keep explicit entries first to control module and migration order.
$modules = ['Home', 'Media', 'System', 'Blog'];
$markers = glob(dirname(__DIR__) . '/modules/[A-Z]*/zi.enabled');
if ($markers === false) {
    throw new RuntimeException('Cannot read module registry');
}
foreach ($markers as $marker) {
    $modules[] = basename(dirname($marker));
}
return array_values(array_unique($modules));
