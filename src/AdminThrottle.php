<?php
declare(strict_types=1);

namespace Zi;

final class AdminThrottle
{
    /** Return the authenticated result, or null while this peer is throttled. */
    public static function verify(string $peer, callable $verify): ?bool
    {
        $directory = ZI_ROOT . '/storage/admin-throttle';
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot initialize admin throttling');
        }
        $key = hash('sha256', $peer);
        $stream = fopen($directory . '/' . substr($key, 0, 3), 'c+');
        if (!$stream) {
            throw new \RuntimeException('Cannot open admin throttle state');
        }
        try {
            if (!flock($stream, LOCK_EX)) {
                throw new \RuntimeException('Cannot lock admin throttle state');
            }
            $raw = stream_get_contents($stream);
            $entries = $raw === '' ? [] : json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            $now = time();
            $entries = array_filter($entries, static fn(array $entry) => $entry['until'] > $now);
            $entry = $entries[$key] ?? ['count'=>0, 'until'=>$now + 300];
            if ($entry['count'] >= 10 || (!isset($entries[$key]) && count($entries) >= 256)) {
                return null;
            }
            $ok = $verify();
            if ($ok && !isset($entries[$key])) {
                return true;
            }
            if ($ok) {
                unset($entries[$key]);
            } else {
                $entry['count']++;
                $entries[$key] = $entry;
            }
            $json = json_encode($entries, JSON_THROW_ON_ERROR);
            rewind($stream);
            if (fwrite($stream, $json) !== strlen($json) || !ftruncate($stream, strlen($json)) || !fflush($stream)) {
                throw new \RuntimeException('Cannot persist admin throttle state');
            }
            return $ok;
        } finally {
            fclose($stream);
        }
    }
}
