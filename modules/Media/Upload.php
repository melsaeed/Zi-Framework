<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\FileInput;

final readonly class Upload
{
    public function decode(FileInput $input, array $files): array
    {
        $file = $files[$input->name] ?? [];
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) {
            throw new \DomainException('Select a file within the upload limit.');
        }
        $path = $file['tmp_name'];
        $input->checkSize((int) filesize($path));
        $mime = $input->detect($path);
        $ext = $input->types[$mime];
        $image = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
        $bytes = $image ? (new ImageProcessor($input))->render($path) : file_get_contents($path);
        $input->checkSize(strlen($bytes));
        $name = pathinfo(basename($file['name']), PATHINFO_FILENAME);
        $name = preg_replace('/[^\p{L}\p{M}\p{N} _-]+/u', '-', $name) ?? '';
        preg_match('/^.{0,140}/us', trim($name, " -"), $match);
        $name = $match[0] ?? '';
        return [($name !== '' ? $name : 'file') . '.' . ($image ? 'webp' : $ext), $image ? 'image/webp' : $mime, $bytes];
    }
}
