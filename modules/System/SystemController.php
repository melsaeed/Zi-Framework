<?php
declare(strict_types=1);

namespace Modules\System;

use Zi\{App, Response};

final readonly class SystemController
{
    public function __construct(private App $app) {}

    public function settings(string $token, bool $write): Response
    {
        $locale = $_GET['locale'] ?? 'en';
        if (!is_string($locale) || !isset(App::LOCALES[$locale])) {
            return new Response('Unknown language', 404);
        }
        $settings = new SiteSettings($this->app->db->connect());
        $site = $settings->get($locale);
        $error = '';
        if ($write) {
            $title = $_POST['title'] ?? null;
            $description = $_POST['description'] ?? null;
            $revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT);
            if (!is_string($title) || !is_string($description) || $revision === false || $revision < 0) {
                return new Response('Invalid settings', 422);
            }
            $site = ['title' => trim($title), 'description' => trim($description), 'revision' => $revision];
            if (preg_match('/^.{0,160}$/usD', $site['title']) !== 1 || preg_match('/^.{0,500}$/usD', $site['description']) !== 1) {
                $error = 'Use up to 160 characters for the title and 500 for the description.';
            } elseif (!$settings->save($locale, $site['title'], $site['description'], $revision)) {
                return new Response('Settings changed in another session. Reload before saving.', 409);
            } else {
                $this->app->cache->clear();
                return new Response('', 303, ['Location' => "/admin/system?locale=$locale"]);
            }
        }
        return new Response($this->app->view->render('System', 'settings', 'en', [
            'site' => $site, 'selected' => $locale, 'token' => $token, 'error' => $error,
        ], admin: true), $error === '' ? 200 : 422);
    }
}
