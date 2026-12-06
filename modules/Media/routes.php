<?php
declare(strict_types=1);

use Modules\Media\MediaController;
use Zi\{App, Response};

return static function (App $app): void {
    $controller = new MediaController($app);
    foreach ([['GET', '/admin/media', 'index'], ['POST', '/admin/media', 'upload'],
        ['GET', '/admin/media/file', 'download']] as [$method, $path, $action]) {
        $app->router->add($method, $path, static fn(): Response => $controller->handle($action));
    }
};
