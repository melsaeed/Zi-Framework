<?php
declare(strict_types=1);

namespace Modules\Blog;

use Modules\System\SiteSettings;
use Zi\{App, Response};

final readonly class BlogController
{
    public function __construct(private App $app) {}

    private function posts(): Posts
    {
        return new Posts($this->app->db->connect());
    }

    public function listing(string $locale, ?string $token = null): Response
    {
        $admin = $token !== null;
        $page = max(1, min(1000000, (int) ($_GET['page'] ?? 1)));
        $status = $admin ? ($_GET['status'] ?? '') : 'published';
        $search = $admin ? ($_GET['q'] ?? '') : '';
        $language = $admin ? ($_GET['language'] ?? '') : $locale;
        if (!is_string($language) || ($language !== '' && !isset(App::LOCALES[$language]))) {
            return new Response('Invalid language', 422);
        }
        if (!in_array($status, ['', ...Posts::STATES], true) || !is_string($search) || strlen($search) > 800) {
            return new Response('Invalid filters', 422);
        }
        $rows = $this->posts()->page($page, $language, $status, $search);
        $next = count($rows) > Posts::LIMIT;
        $items = array_slice($rows, 0, Posts::LIMIT);
        return new Response($this->app->view->render('Blog', $admin ? 'admin-list' : 'listing', $locale,
            compact('page','items','next','status','search','language','token'), admin: $admin));
    }

    public function bulk(): Response
    {
        $action = $_POST['action'] ?? '';
        $selected = $_POST['selected'] ?? [];
        if (!in_array($action, ['trash', 'restore'], true) || !is_array($selected)
            || !$selected || count($selected) > Posts::LIMIT) {
            return new Response('Select an action and at least one post on this page.', 422);
        }
        foreach ($selected as $id => $revision) {
            if (!preg_match('/^[a-f0-9]{32}$/D', (string) $id)
                || filter_var($revision, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                return new Response('Invalid selection. Reload the list.', 422);
            }
        }
        if (!$this->posts()->changeStatus($selected, $action)) {
            return new Response('No posts changed. Reload the list and select posts eligible for this action.', 409);
        }
        $query = http_build_query(array_intersect_key($_GET, array_flip(['page','status','q','language'])));
        return new Response('', 303, ['Location' => '/admin/blog' . ($query === '' ? '' : '?' . $query)]);
    }

    public function feed(string $locale): Response
    {
        $copy = require __DIR__ . "/lang/$locale.php";
        $site = (new SiteSettings($this->app->db->connect()))->get($locale);
        $title = $site['title'] === '' ? $copy['blog'] : $site['title'] . ' · ' . $copy['blog'];
        $rows = $this->posts()->page(1, $locale, 'published');
        return Feed::render($this->app->config->origin() . "/$locale/blog", $locale, $title,
            $site['description'] ?: $copy['feed'], array_slice($rows, 0, Posts::LIMIT));
    }

    public function article(string $locale, string $slug): Response
    {
        $post = $this->posts()->published($locale, $slug);
        return $post ? new Response($this->app->view->render('Blog', 'article', $locale, compact('post')))
            : new Response('Page not found', 404);
    }

    public function edit(string $token, ?string $id, bool $write): Response
    {
        $posts = $this->posts();
        $post = $id === null ? Posts::fields(['locale' => 'en', 'status' => 'draft']) + ['revision' => 0] : $posts->find($id);
        if (!$post) {
            return new Response('Post not found', 404);
        }
        $errors = [];
        if ($write) {
            $revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT);
            if ($revision === false || ($id === null ? $revision !== 0 : $revision < 1)) {
                return new Response('Invalid form revision', 422);
            }
            $post = Posts::fields($_POST) + ['revision' => $revision];
            $errors = Posts::problems($post);
            if (!$errors) {
                try {
                    if (!$posts->save($post, $id ?? bin2hex(random_bytes(16)), $revision)) {
                        return new Response('Another editor saved this post. Reload before saving.', 409);
                    }
                    return new Response('', 303, ['Location' => '/admin/blog']);
                } catch (\PDOException $error) {
                    if ($error->getCode() !== '23000') {
                        throw $error;
                    }
                    $errors['slug'] = 'This URL is already in use for that language.';
                }
            }
        }
        return new Response($this->app->view->render('Blog', 'editor', 'en', compact('id','post','errors','token'), admin: true),
            $errors ? 422 : 200);
    }
}
