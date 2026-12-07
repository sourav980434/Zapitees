<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Generates responsive WebP/AVIF widths, EXIF-corrected orientation, blur placeholders,
 * and updated transparent Rack cutouts whenever images are uploaded via Filament Admin.
 */
class MediaOptimizer
{
    private const WIDTH_TIERS = [320, 640, 1080, 1600];

    /**
     * @return array<string, mixed>|null
     */
    public function processProductUpload(string $relativePath, string $mediaSlug): ?array
    {
        $cleanRel = ltrim($relativePath, '/');
        $srcPath = public_path($cleanRel);
        if (! is_file($srcPath)) {
            return null;
        }

        $gd = $this->loadGdImage($srcPath);
        if (! $gd) {
            return [
                'width' => 0,
                'height' => 0,
                'blur_data_uri' => null,
                'webp_320' => $cleanRel,
                'webp_640' => $cleanRel,
                'webp_1080' => $cleanRel,
                'webp_1600' => $cleanRel,
            ];
        }

        $origW = imagesx($gd);
        $origH = imagesy($gd);
        $outDir = public_path("media/products/{$mediaSlug}");
        if (! is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $prefix = 'admin-'.Str::lower(Str::random(6));
        $blurUri = $this->makeBlurDataUri($gd, $origW, $origH);
        $hasAvif = function_exists('imageavif');
        $result = [
            'width' => $origW,
            'height' => $origH,
            'blur_data_uri' => $blurUri,
        ];

        foreach (self::WIDTH_TIERS as $targetW) {
            if ($origW <= $targetW) {
                $rw = $origW;
                $rh = $origH;
                $canvas = $this->cloneTransparentCanvas($gd, $origW, $origH);
            } else {
                $rw = $targetW;
                $rh = max(1, (int) round($origH * ($targetW / $origW)));
                $canvas = $this->resizeGd($gd, $origW, $origH, $rw, $rh);
            }

            $webpRel = "media/products/{$mediaSlug}/{$prefix}-{$targetW}.webp";
            imagewebp($canvas, public_path($webpRel), 80);
            $result["webp_{$targetW}"] = $webpRel;

            if ($hasAvif) {
                $avifRel = "media/products/{$mediaSlug}/{$prefix}-{$targetW}.avif";
                @imageavif($canvas, public_path($avifRel), 75);
                $result["avif_{$targetW}"] = is_file(public_path($avifRel)) ? $avifRel : null;
            } else {
                $result["avif_{$targetW}"] = null;
            }

            imagedestroy($canvas);
        }

        imagedestroy($gd);

        return $result;
    }

    /**
     * Optimize an uploaded transparent hanger photo into WebP + AVIF without auto-cropping transparency.
     *
     * @return array{webp: string, avif: string|null}|null
     */
    public function processRackUpload(string $relativePath, string $mediaSlug, string $baseDir = 'media/hanging-rack'): ?array
    {
        $cleanRel = ltrim($relativePath, '/');
        $srcPath = public_path($cleanRel);
        if (! is_file($srcPath)) {
            return null;
        }

        $gd = $this->loadGdImage($srcPath);
        if (! $gd) {
            return ['webp' => $cleanRel, 'avif' => null];
        }

        $origW = imagesx($gd);
        $origH = imagesy($gd);
        $safeBase = trim($baseDir, '/');
        $targetDir = $safeBase === 'media/hanging-rack'
            ? $safeBase
            : "{$safeBase}/{$mediaSlug}";
        $outDir = public_path($targetDir);
        if (! is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $rw = min(640, $origW);
        $rh = max(1, (int) round($origH * ($rw / max(1, $origW))));
        $canvas = $this->resizeGd($gd, $origW, $origH, $rw, $rh);

        $stamp = Str::lower(Str::random(6));
        $prefix = Str::limit(Str::slug($mediaSlug) ?: 'hanger', 48, '');
        $webpRel = "{$targetDir}/rack-cutout-{$prefix}-{$stamp}.webp";
        imagewebp($canvas, public_path($webpRel), 88);

        $avifRel = null;
        if (function_exists('imageavif')) {
            $candidate = "{$targetDir}/rack-cutout-{$prefix}-{$stamp}.avif";
            @imageavif($canvas, public_path($candidate), 82);
            if (is_file(public_path($candidate))) {
                $avifRel = $candidate;
            }
        }

        imagedestroy($canvas);
        imagedestroy($gd);

        // Clean up temporary raw upload files after converting to optimized WebP/AVIF.
        if ($cleanRel !== $webpRel && str_contains($cleanRel, 'media/uploads/')) {
            @unlink($srcPath);
        }

        return ['webp' => $webpRel, 'avif' => $avifRel];
    }

    private function loadGdImage(string $path): ?GdImage
    {
        $bytes = @file_get_contents($path);
        if ($bytes === false) {
            return null;
        }

        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }

        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        // Apply EXIF rotation for JPEG camera uploads
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($path);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                $angle = match ($orientation) {
                    3 => 180,
                    6 => -90,
                    8 => 90,
                    default => 0,
                };
                if ($angle !== 0) {
                    $rotated = imagerotate($img, $angle, 0);
                    if ($rotated) {
                        imagedestroy($img);
                        $img = $rotated;
                    }
                }
            } catch (Throwable) {
                // Ignore malformed EXIF segments gracefully
            }
        }

        return $img;
    }

    private function cloneTransparentCanvas(GdImage $src, int $w, int $h): GdImage
    {
        return $this->resizeGd($src, $w, $h, $w, $h);
    }

    private function resizeGd(GdImage $src, int $srcW, int $srcH, int $dstW, int $dstH): GdImage
    {
        $dst = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        return $dst;
    }

    private function makeBlurDataUri(GdImage $src, int $srcW, int $srcH): ?string
    {
        $bw = 24;
        $bh = max(1, (int) round($srcH * ($bw / max(1, $srcW))));
        $tiny = $this->resizeGd($src, $srcW, $srcH, $bw, $bh);
        imagefilter($tiny, IMG_FILTER_GAUSSIAN_BLUR);
        ob_start();
        imagewebp($tiny, null, 50);
        $data = ob_get_clean();
        imagedestroy($tiny);

        return $data ? 'data:image/webp;base64,'.base64_encode($data) : null;
    }
}
