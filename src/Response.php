<?php
declare(strict_types=1);

namespace Zi;

final readonly class Response
{
    public function __construct(public string $body, public int $status = 200, public array $headers = []) {}

    public function send(bool $head = false): void
    {
        http_response_code($this->status);
        foreach ($this->headers + [
            'Content-Type' => 'text/html; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Content-Security-Policy' => "default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'",
        ] as $name => $value) {
            header($name . ': ' . $value);
        }
        if (!$head) {
            echo $this->body;
        }
    }
}
