<?php
declare(strict_types=1);

namespace Modules\Home;

use Zi\{App, Response};

final readonly class HomeController
{
    public function __construct(private App $app) {}

    public function index(string $locale): Response
    {
        $origin = $this->app->config->origin();
        $theme = $this->app->view->theme();
        $html = $this->app->cache->remember("home/$locale/$theme/$origin", 3600,
            function () use ($locale) {
                $site = $this->app->config->get('DB_NAME') === '' ? [] :
                    (new \Modules\System\SiteSettings($this->app->db->connect()))->get($locale);
                return $this->app->view->render('Home', 'home', $locale, compact('site'));
            });
        return new Response($html);
    }

    public function sitemap(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (array_keys(App::LOCALES) as $locale) {
            $xml .= '<url><loc>' . $this->app->config->origin() . "/$locale/blog</loc></url>";
            $xml .= '<url><loc>' . $this->app->config->origin() . "/$locale/controls</loc></url>";
            $xml .= '<url><loc>' . $this->app->config->origin() . "/$locale/</loc></url>";
        }
        return new Response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
