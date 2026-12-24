<?php

namespace Minio\Services;

use Illuminate\Support\Facades\Storage;
use Minio\Models\Media;

/**
 * Reads the pixel size of uploaded images and renders the resized variants
 * (thumb, medium, large, ...) configured in cms.media.variants, using GD.
 *
 * Variants are best-effort: a file GD cannot decode (or a server without
 * GD) simply has none, and url() falls back to the original.
 */
class ImageProcessor
{
    private const SUPPORTED = ['image/jpeg', 'image/png', 'image/webp'];

    public function process(Media $media): void
    {
        if (! $media->isImage() || ! function_exists('imagecreatefromstring')) {
            return;
        }

        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            return;
        }

        $binary = $disk->get($media->path);
        $size = @getimagesizefromstring($binary);

        if ($size === false) {
            return;
        }

        $media->forceFill(['width' => $size[0], 'height' => $size[1]])->save();

        if (! in_array($media->mime_type, self::SUPPORTED, true)) {
            return;
        }

        $source = @imagecreatefromstring($binary);

        if ($source === false) {
            return;
        }

        $variants = [];

        foreach ((array) config('cms.media.variants', []) as $name => $definition) {
            $variant = $this->render($source, $size[0], $size[1], $media, (string) $name, $definition);

            if ($variant !== null) {
                $variants[$name] = $variant;
            }
        }

        imagedestroy($source);

        $media->forceFill(['variants' => $variants ?: null])->save();
    }

    public function deleteVariants(Media $media): void
    {
        foreach ((array) $media->variants as $variant) {
            Storage::disk($media->disk)->delete($variant['path'] ?? '');
        }
    }

    /**
     * @param  array{width?: int, height?: int, crop?: bool}  $definition
     * @return array{path: string, width: int, height: int}|null
     */
    private function render(\GdImage $source, int $width, int $height, Media $media, string $name, array $definition): ?array
    {
        $maxWidth = (int) ($definition['width'] ?? 0);
        $maxHeight = (int) ($definition['height'] ?? 0);

        if ($maxWidth === 0 && $maxHeight === 0) {
            return null;
        }

        $crop = (bool) ($definition['crop'] ?? false) && $maxWidth > 0 && $maxHeight > 0;

        // Never enlarge.
        if (! $crop && ($maxWidth === 0 || $width <= $maxWidth) && ($maxHeight === 0 || $height <= $maxHeight)) {
            return null;
        }

        if ($crop) {
            $scale = max($maxWidth / $width, $maxHeight / $height);
            $targetWidth = $maxWidth;
            $targetHeight = $maxHeight;
        } else {
            $scale = min($maxWidth > 0 ? $maxWidth / $width : INF, $maxHeight > 0 ? $maxHeight / $height : INF);
            $targetWidth = max(1, (int) round($width * $scale));
            $targetHeight = max(1, (int) round($height * $scale));
        }

        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        imagealphablending($target, false);
        imagesavealpha($target, true);

        $sourceWidth = $crop ? (int) round($targetWidth / $scale) : $width;
        $sourceHeight = $crop ? (int) round($targetHeight / $scale) : $height;

        // Crop around the focal point (defaults to the centre).
        $focalX = (float) ($media->focal_x ?? 50) / 100;
        $focalY = (float) ($media->focal_y ?? 50) / 100;
        $offsetX = $crop ? (int) max(0, min($width - $sourceWidth, round($width * $focalX - $sourceWidth / 2))) : 0;
        $offsetY = $crop ? (int) max(0, min($height - $sourceHeight, round($height * $focalY - $sourceHeight / 2))) : 0;

        imagecopyresampled($target, $source, 0, 0, $offsetX, $offsetY, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

        $useWebp = function_exists('imagewebp');
        $extension = $useWebp ? 'webp' : ($media->mime_type === 'image/png' ? 'png' : 'jpg');

        ob_start();

        match ($extension) {
            'webp' => imagewebp($target, null, 82),
            'png' => imagepng($target),
            default => imagejpeg($target, null, 85),
        };

        $data = (string) ob_get_clean();

        imagedestroy($target);

        $directory = dirname($media->path);
        $stem = pathinfo($media->path, PATHINFO_FILENAME);
        $path = ($directory === '.' ? '' : $directory.'/')."variants/{$stem}-{$name}.{$extension}";

        Storage::disk($media->disk)->put($path, $data);

        return ['path' => $path, 'width' => $targetWidth, 'height' => $targetHeight];
    }
}
