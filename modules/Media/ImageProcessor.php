<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\Config;

final readonly class ImageProcessor
{
    public function __construct(private Config $config) {}

    public function render(string $path): string
    {
        $size = getimagesize($path);
        if (!$size || $size[0] * $size[1] > 8000000) {
            throw new \DomainException('Invalid image or image exceeds eight megapixels.');
        }
        [$w, $h] = $size;
        $width = max(1, min(2400, (int) $this->config->get('MEDIA_IMAGE_WIDTH', '1600')));
        $height = max(1, min(2400, (int) $this->config->get('MEDIA_IMAGE_HEIGHT', '1200')));
        $mode = $this->config->get('MEDIA_IMAGE_MODE', 'fit');
        if ($mode === 'crop') {
            $srcW = max(1, (int) min($w, $h * $width / $height));
            $srcH = max(1, (int) min($h, $w * $height / $width));
        } elseif ($mode === 'fit') {
            $ratio = min(1, $width / $w, $height / $h);
            [$srcW, $srcH] = [$w, $h];
            [$width, $height] = [max(1, (int) ($w * $ratio)), max(1, (int) ($h * $ratio))];
        } else {
            throw new \RuntimeException('Invalid MEDIA_IMAGE_MODE');
        }
        $source = imagecreatefromstring(file_get_contents($path));
        if (!$source) {
            throw new \DomainException('Image could not be decoded.');
        }
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, intdiv($w - $srcW, 2), intdiv($h - $srcH, 2),
            $width, $height, $srcW, $srcH);
        ob_start();
        try {
            if (!imagewebp($target, null, 85) || ob_get_length() === 0) {
                throw new \RuntimeException('WebP encoding failed');
            }
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
