<?php
declare(strict_types=1);

namespace Zi;

final readonly class FileInput
{
    /** @param array<string,string> $types Exact Fileinfo MIME types mapped to stored extensions. */
    public function __construct(public string $name, public array $types)
    {
        if (!$types || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/D', $name)) {
            throw new \InvalidArgumentException('A file input needs a name and at least one accepted MIME type.');
        }
        foreach ($types as $mime => $extension) {
            if (!is_string($mime) || !preg_match('~^[a-z0-9][a-z0-9.+_-]*/[a-z0-9][a-z0-9.+_-]*$~D', $mime)
                || !is_string($extension) || !preg_match('/^[a-z0-9]{1,16}$/D', $extension)) {
                throw new \InvalidArgumentException('Use an exact MIME type and a simple file extension.');
            }
        }
    }

    public function render(string $label, array $options = []): string
    {
        return Field::render('file', $this->name, $label, ['accept' => implode(',', array_keys($this->types))] + $options);
    }

    public function detect(string $path): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset($this->types[$mime])) {
            throw new \DomainException('Unsupported file type for this field.');
        }
        return $mime;
    }
}
