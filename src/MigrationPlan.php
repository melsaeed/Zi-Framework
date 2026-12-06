<?php
declare(strict_types=1);

namespace Zi;

final class MigrationPlan
{
    /** @return array<string, string> Pending SQL scripts in release order. */
    public static function pending(array $scripts, array $history): array
    {
        foreach ($history as $name => $checksum) {
            if (!array_key_exists($name, $scripts)) {
                throw new \RuntimeException("Applied migration missing from the release manifest: $name");
            }
            if (!hash_equals($checksum, hash('sha256', $scripts[$name]))) {
                throw new \RuntimeException("Applied migration changed: $name");
            }
        }
        return array_diff_key($scripts, $history);
    }
}
