<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\{Config, FileInput};

final class LegacyPolicy
{
    public static function check(Config $config, FileInput $field): void
    {
        $missing = "\0unset";
        $types = $config->get('MEDIA_TYPES', $missing);
        $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf','text/plain'=>'txt'];
        $allowed = array_intersect($extensions, array_map('trim', explode(',', $types)));
        $legacyBytes = $config->get('MEDIA_MAX_BYTES', $missing);
        $conflicts = [];
        if ($types !== $missing && array_diff_key($field->types, $allowed)) {
            $conflicts[] = 'MEDIA_TYPES';
        }
        if ($legacyBytes !== $missing && $field->maxBytes > (int) $legacyBytes) {
            $conflicts[] = 'MEDIA_MAX_BYTES';
        }
        foreach (['MEDIA_IMAGE_MODE'=>$field->imageMode,'MEDIA_IMAGE_WIDTH'=>$field->imageWidth,
            'MEDIA_IMAGE_HEIGHT'=>$field->imageHeight] as $key=>$current) {
            $previous = $config->get($key, $missing);
            if ($previous !== $missing && $previous !== (string) $current) {
                $conflicts[] = $key;
            }
        }
        if ($conflicts) {
            throw new \DomainException('Reconcile ' . implode(', ', $conflicts)
                . ' with modules/Media/fields/file.php, then retire those legacy settings.');
        }
    }
}
