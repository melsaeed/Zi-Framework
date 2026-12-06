<?php
declare(strict_types=1);

use Zi\{App, Config, Response};

require dirname(__DIR__) . '/bootstrap.php';
ini_set('display_errors', '0');
try {
    $app = new App(Config::load());
    $response = $app->router->dispatch($_SERVER['REQUEST_METHOD'], explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
} catch (Throwable $error) {
    error_log('Zi request error: ' . $error->getMessage());
    $response = new Response('Internal server error', 500);
}
$response->send($_SERVER['REQUEST_METHOD'] === 'HEAD');
