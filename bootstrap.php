<?php
declare(strict_types=1);

define('ZI_ROOT', __DIR__);
spl_autoload_register(static function (string $class): void {
    foreach (['Zi\\' => '/src/', 'Modules\\' => '/modules/'] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = ZI_ROOT . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});
