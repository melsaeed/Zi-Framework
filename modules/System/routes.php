<?php
declare(strict_types=1);

use Modules\System\SystemController;
use Zi\{Admin, App, Response};

return static function (App $app): void {
    $system = new SystemController($app);
    $app->router->add('GET', '/admin', static fn() => new Response('', 302, ['Location' => '/admin/system']));
    foreach (['GET', 'POST'] as $method) {
        $write = $method === 'POST';
        $app->router->add($method, '/admin/system', static fn() => Admin::handle($app->config,
            static fn(string $token) => $system->settings($token, $write), $write));
    }
};
