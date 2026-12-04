<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PwaIconController extends Controller
{
    private const ICONS = [
        '192' => ['pwa_icon_192_path', 192, 'any', 'pwa-icon-192.png'],
        '512' => ['pwa_icon_512_path', 512, 'any', 'pwa-icon-512.png'],
        'maskable-512' => ['pwa_maskable_icon_512_path', 512, 'maskable', 'pwa-icon-maskable-512.png'],
    ];

    public static function manifestIcons(?SiteSetting $settings): array
    {
        $revision = substr(hash('sha256', json_encode([
            'ografi-blue-20261125-v2',
            $settings?->pwa_icon_192_path,
            $settings?->pwa_icon_512_path,
            $settings?->pwa_maskable_icon_512_path,
            $settings?->updated_at?->format('Y-m-d H:i:s.u'),
        ])), 0, 16);

        $icons = [];
        $hasStandardIcon = self::uploadedPng($settings?->pwa_icon_192_path, 192) !== null
            || self::uploadedPng($settings?->pwa_icon_512_path, 512) !== null;
        $canResize = function_exists('imagecreatefromstring') && function_exists('imagepng');
        foreach (self::ICONS as $icon => [$column, $size, $purpose, $fallback]) {
            // Use an actual public PNG for defaults. Uploaded icons use an
            // extensionless Laravel route because some web servers intercept
            // requests ending in .png before they reach the application.
            $custom = self::uploadedPng($settings?->{$column}, $size) !== null
                || ($hasStandardIcon && $canResize);
            $icons[] = [
                'src' => $custom
                    ? route('pwa.icon', ['icon' => $icon, 'v' => $revision], false)
                    : '/assets/img/meta/'.$fallback.'?v='.$revision,
                'sizes' => $size.'x'.$size,
                'type' => 'image/png',
                'purpose' => $purpose,
            ];
        }
        return $icons;
    }

    public function personal(string $variant, string $size): Response
    {
        $options = \App\Support\PersonalAppIcon::OPTIONS;
        abort_unless(isset($options[$variant]) && $variant !== 'classic' && in_array($size, ['192','512'], true), 404);
        $settings = SiteSetting::current();
        $original = $this->show('512')->getContent();
        if (! function_exists('imagecreatefromstring')) return $this->show($size);
        $source = @imagecreatefromstring($original);
        if (! $source) return $this->show($size);
        $n = (int) $size;
        $canvas = imagecreatetruecolor($n, $n);
        $rgb = static fn ($hex) => [hexdec(substr($hex,1,2)),hexdec(substr($hex,3,2)),hexdec(substr($hex,5,2))];
        $bg = $rgb($options[$variant][1]);
        $fg = $rgb($options[$variant][2]);
        $bgColor = imagecolorallocate($canvas, ...$bg);
        imagefill($canvas, 0, 0, $bgColor);
        $area = (int) ($n * .68);
        $offset = (int) (($n - $area) / 2);
        $scaled = imagecreatetruecolor($area,$area);
        imagealphablending($scaled,false);
        imagefill($scaled,0,0,imagecolorallocatealpha($scaled,0,0,0,127));
        imagecopyresampled($scaled,$source,0,0,0,0,$area,$area,imagesx($source),imagesy($source));
        for ($y=0;$y<$area;$y++) for ($x=0;$x<$area;$x++) {
            $pixel = imagecolorat($scaled,$x,$y);
            $alpha = 1 - (($pixel >> 24) & 127)/127;
            $r = ($pixel >> 16) & 255; $g = ($pixel >> 8) & 255; $b = $pixel & 255;
            // Preserve the blue brand silhouette, discard light neutral background.
            $weight = $alpha * max(0,min(1,($b-min($r,$g))/65));
            if ($weight < .01) continue;
            $color = imagecolorallocate($canvas,(int)round($bg[0]+($fg[0]-$bg[0])*$weight),(int)round($bg[1]+($fg[1]-$bg[1])*$weight),(int)round($bg[2]+($fg[2]-$bg[2])*$weight));
            imagesetpixel($canvas,$x+$offset,$y+$offset,$color);
        }
        ob_start(); imagepng($canvas); $png = ob_get_clean();
        return response($png,200,['Content-Type'=>'image/png','Cache-Control'=>'public, max-age=3600','X-Content-Type-Options'=>'nosniff']);
    }

    public function show(string $icon): Response
    {
        abort_unless(isset(self::ICONS[$icon]), 404);
        [$column, $size, $purpose, $fallback] = self::ICONS[$icon];
        $settings = SiteSetting::current();

        // The PWA management panel is authoritative. Do not replace its
        // uploads with the website header logo or depend on /storage symlinks.
        $png = self::uploadedPng($settings?->{$column}, $size);

        // If only one standard icon was uploaded, derive the missing size
        // when GD is available. Maskable images get a padded white background.
        if ($png === null && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $source = self::uploadedPng($settings?->pwa_icon_512_path, 512)
                ?? self::uploadedPng($settings?->pwa_icon_192_path, 192);
            if ($source !== null) {
                $png = $this->resize($source, $size, $purpose === 'maskable');
            }
        }

        $png ??= file_get_contents(public_path('assets/img/meta/'.$fallback));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public static function uploadedPng(?string $path, int $size): ?string
    {
        if (blank($path)) return null;
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($path) || $disk->size($path) > 5 * 1024 * 1024) return null;
            $contents = $disk->get($path);
            if (! is_string($contents)) return null;
            $info = @getimagesizefromstring($contents);
            if ($info && $info[0] === $size && $info[1] === $size && $info[2] === IMAGETYPE_PNG) {
                return $contents;
            }
        } catch (\Throwable) {
            // A missing or unreadable upload must not break the manifest.
        }
        return null;
    }

    private function resize(string $bytes, int $size, bool $maskable): ?string
    {
        $source = @imagecreatefromstring($bytes);
        if (! $source) return null;
        $canvas = imagecreatetruecolor($size, $size);
        if (! $canvas) return null;
        if ($maskable) {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            $area = (int) floor($size * 0.56);
        } else {
            imagealphablending($canvas, false);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            imagesavealpha($canvas, true);
            $area = $size;
        }
        $offset = (int) floor(($size - $area) / 2);
        imagecopyresampled($canvas, $source, $offset, $offset, 0, 0, $area, $area, imagesx($source), imagesy($source));
        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();
        return is_string($png) && $png !== '' ? $png : null;
    }
}
