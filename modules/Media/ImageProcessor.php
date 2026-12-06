<?php
declare(strict_types=1);

namespace Modules\Media;

use Zi\FileInput;

final readonly class ImageProcessor
{
    public function __construct(private FileInput $input) {}

    public function render(string $path): string
    {
        $size = getimagesize($path);
        if (!$size || $size[0] * $size[1] > 8000000) {
            throw new \DomainException('Invalid image or image exceeds eight megapixels.');
        }
        [$w, $h] = $size;
        $width = $this->input->imageWidth;
        $height = $this->input->imageHeight;
        if ($this->input->imageMode === 'crop') {
            $srcW = max(1, (int) min($w, $h * $width / $height));
            $srcH = max(1, (int) min($h, $w * $height / $width));
        } else {
            $ratio = min(1, $width / $w, $height / $h);
            [$srcW, $srcH] = [$w, $h];
            [$width, $height] = [max(1, (int) ($w * $ratio)), max(1, (int) ($h * $ratio))];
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
