<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\{App, Response};

final readonly class MediaController
{
    private MediaRepository $media;

    public function __construct(private App $app)
    {
        $this->media = new MediaRepository($app->db);
    }

    public function handle(string $action): Response
    {
        $hash = $this->app->config->get('MEDIA_ADMIN_HASH');
        if ($hash === '' || ($_SERVER['HTTPS'] ?? '') !== 'on') {
            return new Response('Page not found', 404);
        }
        if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'admin' || !password_verify($_SERVER['PHP_AUTH_PW'] ?? '', $hash)) {
            return new Response('Authentication required', 401, ['WWW-Authenticate' => 'Basic realm="Zi media"', 'Cache-Control' => 'no-store']);
        }
        session_name('ZI_MEDIA');
        session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_secure' => 1,
            'cookie_httponly' => 1, 'cookie_samesite' => 'Strict', 'cookie_path' => '/admin/media']);
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $token = $_SESSION['csrf'];
        session_write_close();
        $response = match ($action) {
            'index' => $this->index($token),
            'upload' => $this->upload($token),
            'download' => $this->download(),
        };
        return new Response($response->body, $response->status, ['Cache-Control' => 'private, no-store'] + $response->headers);
    }

    private function index(string $token): Response
    {
        $page = max(1, min(1000000, (int) ($_GET['page'] ?? 1)));
        $items = $this->media->page($page);
        $types = (new Upload($this->app->config))->enabledTypes();
        return new Response($this->app->view->render('Media', 'library', 'en', compact('page', 'items', 'token', 'types'), admin: true));
    }

    private function upload(string $token): Response
    {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf'])) {
            return new Response('Reload the library and try again.', 403);
        }
        try {
            $values = (new Upload($this->app->config))->decode($_FILES['file'] ?? []);
            $this->media->save(...$values);
        } catch (\DomainException $error) {
            return new Response($error->getMessage(), 422);
        }
        if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
            return new Response('{"saved":true}', 201, ['Content-Type' => 'application/json']);
        }
        return new Response('', 303, ['Location' => '/admin/media']);
    }

    private function download(): Response
    {
        $id = $_GET['id'] ?? null;
        $row = is_string($id) && preg_match('/^[a-f0-9]{32}$/D', $id) ? $this->media->find($id) : false;
        if (!$row) {
            return new Response('File not found', 404);
        }
        return new Response($row['payload'], 200, ['Content-Type' => $row['mime'], 'Content-Disposition' => 'attachment']);
    }
}
