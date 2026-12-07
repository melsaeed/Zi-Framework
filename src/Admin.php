<?php
declare(strict_types=1);

namespace Zi;

final class Admin
{
    public static function handle(Config $config, callable $handler, bool $write = false, bool $media = false): Response
    {
        $hashes = array_filter([$config->get('ADMIN_PASSWORD_HASH'), $media ? $config->get('MEDIA_ADMIN_HASH') : '']);
        $private = ['Cache-Control' => 'private, no-store'];
        if (!$hashes || ($_SERVER['HTTPS'] ?? '') !== 'on') {
            return new Response('Page not found', 404, $private);
        }
        $authenticated = false;
        if (isset($_SERVER['PHP_AUTH_USER'])) {
            $peer = $_SERVER['REMOTE_ADDR'] ?? 'local';
            $authenticated = AdminThrottle::verify($peer, static function () use ($hashes): bool {
                if ($_SERVER['PHP_AUTH_USER'] === 'admin') {
                    foreach ($hashes as $hash) {
                        if (password_verify($_SERVER['PHP_AUTH_PW'] ?? '', $hash)) {
                            return true;
                        }
                    }
                }
                return false;
            });
            if ($authenticated === null) {
                return new Response('Too many failed sign-in attempts.', 429, $private + ['Retry-After' => '300']);
            }
            if (!$authenticated) {
                error_log('Zi admin authentication failed for peer ' . $peer);
            }
        }
        if (!$authenticated) {
            return new Response('Authentication required', 401, $private + ['WWW-Authenticate' => 'Basic realm="Zi administration"']);
        }
        session_name('ZI_ADMIN');
        session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_secure' => 1,
            'cookie_httponly' => 1, 'cookie_samesite' => 'Strict', 'cookie_path' => '/admin']);
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $token = $_SESSION['csrf'];
        session_write_close();
        if ($write && (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf']))) {
            return new Response('Reload the form and try again.', 403, $private);
        }
        $result = $handler($token);
        return new Response($result->body, $result->status, $private + $result->headers);
    }
}
