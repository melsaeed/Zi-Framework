<?php
declare(strict_types=1);

// Serve known static assets directly when using PHP's local development server.
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (preg_match('~^/assets/[a-zA-Z0-9_-]+\.(?:css|js)$~D', $path) && is_file(__DIR__ . '/public' . $path)) {
    return false;
}
require __DIR__ . '/public/index.php';
