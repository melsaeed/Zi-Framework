<?php
declare(strict_types=1);

namespace Modules\Blog;

use Zi\{App, Response};

final readonly class BlogController
{
    public function __construct(private App $app) {}

    private function posts(): Posts
    {
        return new Posts($this->app->db->connect());
    }

    public function listing(string $locale, bool $admin = false): Response
    {
        $page = max(1, min(1000000, (int) ($_GET['page'] ?? 1)));
        $status = $admin ? ($_GET['status'] ?? '') : 'published';
        $search = $admin ? ($_GET['q'] ?? '') : '';
        if (!in_array($status, ['', ...Posts::STATES], true) || !is_string($search) || strlen($search) > 800) {
            return new Response('Invalid filters', 422);
        }
        $rows = $this->posts()->page($page, $admin ? '' : $locale, $status, $search);
        $next = count($rows) > Posts::LIMIT;
        $items = array_slice($rows, 0, Posts::LIMIT);
        return new Response($this->app->view->render('Blog', $admin ? 'admin-list' : 'listing', $locale,
            compact('page','items','next','status','search'), admin: $admin));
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
