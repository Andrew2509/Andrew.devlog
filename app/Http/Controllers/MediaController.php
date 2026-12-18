<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MediaController extends Controller
{
    /**
     * Serve base64-stored brand assets (logo / footer-logo / favicon) as cacheable,
     * GD-optimized HTTP responses instead of embedding megabytes of base64 in HTML.
     */
    public function brand(Request $request, string $type): Response
    {
        $settingMap = [
            'logo' => [
                'key' => 'site_logo',
                'max_width' => 480,
                'allow_webp' => true,
                'fallback' => public_path('assets/image/optimized/logo-studio-576.png'),
            ],
            'footer-logo' => [
                'key' => 'footer_logo',
                'max_width' => 480,
                'allow_webp' => true,
                'fallback' => public_path('assets/image/optimized/logo-studio-576.png'),
            ],
            'favicon' => [
                'key' => 'site_favicon',
                'max_width' => 192,
                'allow_webp' => false,
                'fallback' => public_path('assets/image/optimized/favicon-192.png'),
            ],
        ];

        $cfg = $settingMap[$type] ?? null;
        if (!$cfg) {
            abort(404);
        }

        $raw = (string) Setting::getValue($cfg['key'], '');
        if (!str_starts_with($raw, 'data:image/')) {
            if (is_file($cfg['fallback'])) {
                $bytes = (string) file_get_contents($cfg['fallback']);
                return $this->cachedImageResponse($request, $bytes, 'image/png', md5($bytes));
            }
            abort(404);
        }

        if (!preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $raw, $m)) {
            abort(404);
        }

        $sourceMime = strtolower($m[1]);
        $decoded = base64_decode($m[2], true);
        if ($decoded === false || $decoded === '') {
            abort(404);
        }

        $acceptsWebp = $cfg['allow_webp']
            && !$request->boolean('png')
            && str_contains(strtolower((string) $request->header('Accept', '')), 'image/webp')
            && function_exists('imagewebp');

        $targetFormat = $acceptsWebp ? 'webp' : 'orig';
        $hash = md5($decoded . '|' . $cfg['max_width'] . '|' . $targetFormat);

        // Fast 304 check before touching disk/GD
        $etag = '"' . $hash . '"';
        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'Vary' => 'Accept',
            ]);
        }

        // Keep SVG/ICO raw without rasterizing
        if ($sourceMime === 'image/svg+xml' || $sourceMime === 'image/x-icon' || $sourceMime === 'image/vnd.microsoft.icon') {
            return $this->cachedImageResponse($request, $decoded, $sourceMime, $hash);
        }

        // Disk cache in storage/framework/cache/brand (immune to serializable_classes=false)
        $cacheDir = storage_path('framework/cache/brand');
        $ext = $acceptsWebp ? 'webp' : 'png';
        $cachePath = $cacheDir . DIRECTORY_SEPARATOR . $type . '_' . $hash . '.' . $ext;
        $outMime = $acceptsWebp ? 'image/webp' : 'image/png';

        if (is_file($cachePath)) {
            $bytes = (string) file_get_contents($cachePath);
            if ($bytes !== '') {
                return $this->cachedImageResponse($request, $bytes, $outMime, $hash);
            }
        }

        $optimizedBytes = $this->optimizeImageBinary($decoded, $cfg['max_width'], $acceptsWebp);
        if ($optimizedBytes !== null) {
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }
            @file_put_contents($cachePath, $optimizedBytes);
            return $this->cachedImageResponse($request, $optimizedBytes, $outMime, $hash);
        }

        return $this->cachedImageResponse($request, $decoded, $sourceMime, $hash);
    }

    private function optimizeImageBinary(string $binary, int $maxWidth, bool $asWebp): ?string
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
            return null;
        }

        $src = @imagecreatefromstring($binary);
        if (!$src) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return null;
        }

        $targetW = min($origW, $maxWidth);
        $targetH = max(1, (int) round($origH * ($targetW / $origW)));

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        imagedestroy($src);

        ob_start();
        if ($asWebp && function_exists('imagewebp')) {
            imagewebp($dst, null, 88);
        } else {
            imagepng($dst, null, 9);
        }
        $output = ob_get_clean();
        imagedestroy($dst);

        return is_string($output) && $output !== '' ? $output : null;
    }

    private function cachedImageResponse(Request $request, string $bytes, string $mime, string $hash): Response
    {
        $etag = '"' . $hash . '"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'Vary' => 'Accept',
            ]);
        }

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => $etag,
            'Vary' => 'Accept',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
