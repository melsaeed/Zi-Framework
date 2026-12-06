<?php
declare(strict_types=1);

use Modules\Home\HomeController;
use Zi\{App, Response};

return static function (App $app): void {
    $home = new HomeController($app);
    $app->router->add('GET', '/', static fn() => new Response('', 302, ['Location' => '/en/']));
    foreach (App::LOCALES as $locale => $direction) {
        $app->router->add('GET', "/$locale/controls", static fn() => new Response($app->view->render('Home', 'controls', $locale)));
        $app->router->add('GET', "/$locale/", static fn() => $home->index($locale));
    }
    $app->router->add('GET', '/sitemap.xml', static fn() => $home->sitemap());
    $app->router->add('GET', '/robots.txt', static fn() => new Response(
        "User-agent: *\nDisallow: /admin/\nSitemap: " . $app->config->origin() . "/sitemap.xml\n",
        200, ['Content-Type' => 'text/plain; charset=utf-8']));
};
