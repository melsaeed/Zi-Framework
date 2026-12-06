<?php
declare(strict_types=1);

use Modules\Blog\BlogController;
use Zi\{Admin, App};

return static function (App $app): void {
    $blog = new BlogController($app);
    foreach (array_keys(App::LOCALES) as $locale) {
        $app->router->add('GET', "/$locale/blog", static fn() => $blog->listing($locale));
        $app->router->add('GET', "/$locale/blog/feed.xml", static fn() => $blog->feed($locale));
        $app->router->add('GET', "/$locale/blog/{slug}", static fn(string $slug) => $blog->article($locale, $slug));
    }
    $app->router->add('GET', '/admin/blog', static fn() => Admin::handle($app->config, static fn($token) => $blog->listing('en', $token)));
    $app->router->add('POST', '/admin/blog/bulk', static fn() => Admin::handle($app->config, $blog->bulk(...), write: true));
    foreach (['GET', 'POST'] as $method) {
        $write = $method === 'POST';
        $app->router->add($method, '/admin/blog/new', static fn() => Admin::handle($app->config,
            static fn($token) => $blog->edit($token, null, $write), $write));
        $app->router->add($method, '/admin/blog/edit/{id}', static fn($id) => Admin::handle($app->config,
            static fn($token) => $blog->edit($token, $id, $write), $write));
    }
};
