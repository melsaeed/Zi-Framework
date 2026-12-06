<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\{Config, FileInput};

final readonly class Upload
{
    public function __construct(private Config $config) {}

    public function decode(FileInput $input, array $files): array
    {
        $file = $files[$input->name] ?? [];
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) {
            throw new \DomainException('Select a file within the upload limit.');
        }
        $path = $file['tmp_name'];
        $limit = min(10000000, (int) $this->config->get('MEDIA_MAX_BYTES', '5242880'));
        if (filesize($path) > $limit || filesize($path) === 0) {
            throw new \DomainException('File exceeds the configured size or is empty.');
        }
        $mime = $input->detect($path);
        $ext = $input->types[$mime];
        $image = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
        $bytes = $image ? (new ImageProcessor($this->config))->render($path) : file_get_contents($path);
        if (strlen($bytes) > $limit) {
            throw new \DomainException('Processed file exceeds the configured size.');
        }
        $name = pathinfo(basename($file['name']), PATHINFO_FILENAME);
        $name = substr(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), 0, 140);
        return [($name ?: 'file') . '.' . ($image ? 'webp' : $ext), $image ? 'image/webp' : $mime, $bytes];
    }
}
