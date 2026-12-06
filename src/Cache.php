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
        $file = $this->directory . '/' . hash('sha256', $key) . '.json';
        $raw = @file_get_contents($file);
        $item = $raw === false ? null : json_decode($raw, true);
        if (is_array($item) && ($item['expires'] ?? 0) > time()) {
            return $item['value'];
        }
        $value = $producer();
        $json = json_encode(['expires' => time() + $ttl, 'value' => $value], JSON_THROW_ON_ERROR);
        $tmp = tempnam($this->directory, 'zi-');
        try {
            if ($tmp === false || file_put_contents($tmp, $json) !== strlen($json) || !rename($tmp, $file)) {
                throw new \RuntimeException('Cannot write cache');
            }
        } finally {
            if ($tmp !== false && is_file($tmp)) {
                unlink($tmp);
            }
        }
        return $value;
    }

    public function clear(): void
    {
        $this->prepare();
        foreach (glob($this->directory . '/*.json') ?: [] as $file) {
            if (!unlink($file) && is_file($file)) {
                throw new \RuntimeException('Cannot clear cache');
            }
        }
    }
}
