<?php
declare(strict_types=1);

namespace Zi;

final readonly class Config
{
    public function __construct(private array $values) {}

    public static function load(): self
    {
        $file = ZI_ROOT . '/.env';
        $values = is_file($file) ? parse_ini_file($file, false, INI_SCANNER_RAW) : [];
        if ($values === false) {
            throw new \RuntimeException('Invalid .env configuration');
        }
        return new self($values);
    }

    public function get(string $name, string $default = ''): string
    {
        $external = getenv($name);
        return $external === false ? ($this->values[$name] ?? $default) : $external;
    }

    public function origin(): string
    {
        $url = rtrim($this->get('APP_URL', 'http://localhost:8000'), '/');
        if (!preg_match('~^https?://[a-z0-9.-]+(:[0-9]+)?$~iD', $url)) {
            throw new \RuntimeException('APP_URL must be a web origin');
        }
        return $url;
    }
}
