<?php
declare(strict_types=1);

namespace Zi;

final class Router
{
    private array $routes = [];
    private array $patterns = [];

    public function add(string $method, string $path, callable $handler): void
    {
        if (str_contains($path, '{')) {
            $segments = explode('/', trim($path, '/'));
            $parts = [];
            $names = [];
            foreach ($segments as $segment) {
                if (preg_match('/^\{([a-zA-Z][a-zA-Z0-9_]*)\}$/D', $segment, $match)) {
                    if (in_array($match[1], $names, true)) {
                        throw new \LogicException("Repeated parameter in $path");
                    }
                    $names[] = $match[1];
                    $parts[] = '([A-Za-z0-9_-]+)';
                } else {
                    if (strpbrk($segment, '{}') !== false) {
                        throw new \LogicException("Invalid parameter in $path");
                    }
                    $parts[] = preg_quote($segment, '~');
                }
            }
            $bucket = str_starts_with($segments[0], '{') ? '*' : $segments[0];
            $pattern = '~^/' . implode('/', $parts) . (str_ends_with($path, '/') ? '/' : '') . '$~D';
            if (isset($this->patterns[$bucket][$pattern][$method])) {
                throw new \LogicException("Duplicate route $method $path");
            }
            $this->patterns[$bucket][$pattern][$method] = $handler;
            return;
        }
        if (isset($this->routes[$path][$method])) {
            throw new \LogicException("Duplicate route $method $path");
        }
        $this->routes[$path][$method] = $handler;
    }

    public function dispatch(string $method, string $path): Response
    {
        $handlers = $this->routes[$path] ?? [];
        $parameters = [];
        if (!$handlers) {
            $prefix = explode('/', ltrim($path, '/'), 2)[0];
            foreach ([$prefix, '*'] as $bucket) {
                foreach ($this->patterns[$bucket] ?? [] as $pattern => $candidates) {
                    if (preg_match($pattern, $path, $matches)) {
                        $handlers = $candidates;
                        $parameters = array_slice($matches, 1);
                        break 2;
                    }
                }
            }
        }
        if (!$handlers) {
            return new Response('Page not found', 404);
        }
        $handler = $handlers[$method === 'HEAD' ? 'GET' : $method] ?? null;
        $allowed = array_keys($handlers);
        if (isset($handlers['GET'])) {
            $allowed[] = 'HEAD';
        }
        return $handler ? $handler(...$parameters) : new Response('Method not allowed', 405, ['Allow' => implode(', ', $allowed)]);
    }
}
