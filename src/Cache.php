<?php
declare(strict_types=1);

namespace Zi;

final readonly class Cache
{
    public function __construct(private string $directory) {}

    public function prepare(): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0750, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Cannot create cache directory');
        }
    }

    public function remember(string $key, int $ttl, callable $producer): mixed
    {
        $this->prepare();
        $marker = $this->directory . '/generation';
        $generation = is_file($marker) ? file_get_contents($marker) : 'initial';
        if ($generation === false) {
            throw new \RuntimeException('Cannot read cache generation');
        }
        $file = $this->directory . '/' . $generation . '-' . hash('sha256', $key) . '.json';
        $raw = @file_get_contents($file);
        $item = $raw === false ? null : json_decode($raw, true);
        if (is_array($item) && ($item['expires'] ?? 0) > time()) {
            return $item['value'];
        }
        $value = $producer();
        $json = json_encode(['expires' => time() + $ttl, 'value' => $value], JSON_THROW_ON_ERROR);
        $this->write($file, $json);
        return $value;
    }

    private function write(string $file, string $contents): void
    {
        $tmp = tempnam($this->directory, 'zi-');
        try {
            if ($tmp === false || file_put_contents($tmp, $contents) !== strlen($contents)
                || !chmod($tmp, 0640) || !rename($tmp, $file)) {
                throw new \RuntimeException('Cannot write cache');
            }
        } finally {
            if ($tmp !== false && is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public function clear(): void
    {
        $this->prepare();
        $previous = glob($this->directory . '/*.json');
        if ($previous === false) {
            throw new \RuntimeException('Cannot list cache entries');
        }
        $this->write($this->directory . '/generation', bin2hex(random_bytes(16)));
        foreach ($previous as $file) {
            if (!@unlink($file) && is_file($file)) {
                throw new \RuntimeException('Cannot clear cache');
            }
        }
    }
}
