<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\Config;

final readonly class Upload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'application/pdf' => 'pdf', 'text/plain' => 'txt'];

    public function __construct(private Config $config) {}

    public function enabledTypes(): array
    {
        $configured = array_map('trim', explode(',', $this->config->get('MEDIA_TYPES', 'jpg,png,webp,pdf,txt')));
        return array_intersect(self::TYPES, $configured);
    }

    public function decode(array $file): array
    {
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) {
            throw new \DomainException('Select a file within the upload limit.');
        }
        $path = $file['tmp_name'];
        $limit = min(10000000, (int) $this->config->get('MEDIA_MAX_BYTES', '5242880'));
        if (filesize($path) > $limit || filesize($path) === 0) {
            throw new \DomainException('File exceeds the configured size or is empty.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $ext = self::TYPES[$mime] ?? '';
        $enabled = $this->enabledTypes();
        if ($ext === '' || !in_array($ext, $enabled, true)) {
            throw new \DomainException('Unsupported file type.');
        }
        $bytes = str_starts_with($mime, 'image/') ? (new ImageProcessor($this->config))->render($path) : file_get_contents($path);
        if (strlen($bytes) > $limit) {
            throw new \DomainException('Processed file exceeds the configured size.');
        }
        $name = pathinfo(basename($file['name']), PATHINFO_FILENAME);
        $name = substr(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), 0, 140);
        $image = str_starts_with($mime, 'image/');
        return [($name ?: 'file') . '.' . ($image ? 'webp' : $ext), $image ? 'image/webp' : $mime, $bytes];
    }
}
