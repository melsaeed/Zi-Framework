<?php
declare(strict_types=1);

namespace Zi;

final readonly class FileInput
{
    /** @param array<string,string> $types Exact Fileinfo MIME types mapped to stored extensions. */
    public function __construct(
        public string $name,
        public array $types,
        public int $maxBytes = 5242880,
        public string $imageMode = 'fit',
        public int $imageWidth = 1600,
        public int $imageHeight = 1200,
    ) {
        if ($maxBytes < 1 || $maxBytes > 10000000) {
            throw new \InvalidArgumentException('Choose a byte limit between 1 and 10000000.');
        }
        if (!in_array($imageMode, ['fit', 'crop'], true) || min($imageWidth, $imageHeight) < 1
            || max($imageWidth, $imageHeight) > 2400) {
            throw new \InvalidArgumentException('Choose fit or crop and dimensions between 1 and 2400 pixels.');
        }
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

    public function checkSize(int $bytes): void
    {
        if ($bytes < 1 || $bytes > $this->maxBytes) {
            throw new \DomainException("File must contain between 1 and {$this->maxBytes} bytes.");
        }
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
