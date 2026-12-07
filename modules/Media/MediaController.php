<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\{Admin, App, Response};

final readonly class MediaController
{
    private MediaRepository $media;

    public function __construct(private App $app)
    {
        $this->media = new MediaRepository($app->db);
    }

    public function handle(string $action): Response
    {
        return Admin::handle($this->app->config, fn(string $token) => match ($action) {
            'index' => $this->index($token),
            'upload' => $this->upload(),
            'download' => $this->download(),
        }, write: $action === 'upload', media: true);
    }

    private function index(string $token): Response
    {
        $page = max(1, min(1000000, (int) ($_GET['page'] ?? 1)));
        $items = $this->media->page($page);
        $input = require __DIR__ . '/fields/file.php';
        return new Response($this->app->view->render('Media', 'library', 'en', compact('page', 'items', 'token', 'input'), admin: true));
    }

    private function upload(): Response
    {
        try {
            $input = require __DIR__ . '/fields/file.php';
            LegacyPolicy::check($this->app->config, $input);
            $values = (new Upload())->decode($input, $_FILES);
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
        return new Response($row['payload'], 200, ['Content-Type' => $row['mime'], 'Content-Disposition' => "attachment; filename*=UTF-8''" . rawurlencode($row['label'])]);
    }
}
