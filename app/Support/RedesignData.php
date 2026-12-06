<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Yeni tasarımın sayfalarının, sağ sütundan başka yerde de gösterdiği veriler (Keşfet). Sorgular AppServiceProvider'daki
 * layouts.app bileşeninin aynısı; sayfa düzenden önce çizildiği için burada da hesaplanır, istek başına bir kez.
 */
final class RedesignData
{
    /** @return Collection<string, int> etiket => yazı sayısı */
    public static function popularTags(int $limit = 8): Collection
    {
        return self::remember('r6.tags.'.$limit, fn () => Post::query()
            ->published()
            ->latest('published_at')
            ->limit(200)
            ->pluck('tags')
            ->flatMap(fn ($tags) => $tags ?? [])
            ->filter(fn ($tag) => is_string($tag) && trim($tag) !== '')
            ->countBy()
            ->sortDesc()
            ->take($limit));
    }

    /** @return Collection<int, User> */
    public static function popularAuthors(int $limit = 5): Collection
    {
        return self::remember('r6.authors.'.$limit, fn () => User::query()
            ->whereNotNull('username')
            ->where('username', '<>', '')
            ->withCount('posts')
            ->orderByDesc('posts_count')
            ->limit($limit)
            ->get());
    }

    /**
     * Sol menünün kanalları: etkin olanların hepsi, ada göre (en çok $limit). İlk yedisi görünür, kalanı "Tümünü göster"
     * ile açılır. layouts.app bileşenindeki navigationChannels 8 ile sınırlı olduğu için ayrı sorgu.
     *
     * @return Collection<int, Channel>
     */
    public static function navigationChannels(int $limit = 100): Collection
    {
        return self::remember('r6.channels.'.$limit, fn () => Channel::query()->active()->orderBy('name')->limit($limit)->get());
    }

    /**
     * Sol sütunun altındaki uygulama QR kodu (SVG, /uygulama adresine gider). Yönetim panelinin (Filament) kullandığı
     * chillerlan/php-qrcode ile çizilir, adres değişmedikçe önbellekten gelir. Kütüphane yoksa null (QR görünmez).
     */
    public static function appQrSvg(): ?string
    {
        if (! class_exists(\chillerlan\QRCode\QRCode::class)) {
            return null;
        }

        return self::qrSvg(route('redesign.app'));
    }

    public static function qrSvg(string $url): ?string
    {
        if (! class_exists(\chillerlan\QRCode\QRCode::class)) {
            return null;
        }

        return \Illuminate\Support\Facades\Cache::rememberForever('r6.app-qr.'.md5($url), function () use ($url): ?string {
            try {
                $options = new \chillerlan\QRCode\QROptions([
                    'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                    'outputBase64' => false,
                    'eccLevel' => \chillerlan\QRCode\Common\EccLevel::H,
                    'addQuietzone' => false,
                    'svgAddXmlHeader' => false,
                    'drawLightModules' => false,
                    'connectPaths' => true,
                    'cssClass' => 'qr-c',
                ]);

                return (new \chillerlan\QRCode\QRCode($options))->render($url);
            } catch (\Throwable) {
                return null;
            }
        });
    }

    public static function profileQrSvg(string $url): ?string
    {
        if (! class_exists(\chillerlan\QRCode\QRCode::class)) {
            return null;
        }

        return \Illuminate\Support\Facades\Cache::remember('r6.profile-qr.v1.'.md5($url), now()->addDay(), function () use ($url): ?string {
            try {
                $options = new \chillerlan\QRCode\QROptions([
                    'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                    'outputBase64' => false,
                    'eccLevel' => \chillerlan\QRCode\Common\EccLevel::H,
                    'addQuietzone' => true,
                    'quietzoneSize' => 4,
                    'svgAddXmlHeader' => false,
                    'drawLightModules' => true,
                    'drawCircularModules' => true,
                    'circleRadius' => 0.48,
                    'keepAsSquare' => [
                        \chillerlan\QRCode\Data\QRMatrix::M_FINDER,
                        \chillerlan\QRCode\Data\QRMatrix::M_FINDER_DARK,
                        \chillerlan\QRCode\Data\QRMatrix::M_FINDER_DOT,
                        \chillerlan\QRCode\Data\QRMatrix::M_FINDER_DOT_LIGHT,
                        \chillerlan\QRCode\Data\QRMatrix::M_ALIGNMENT,
                        \chillerlan\QRCode\Data\QRMatrix::M_ALIGNMENT_DARK,
                        \chillerlan\QRCode\Data\QRMatrix::M_QUIETZONE,
                    ],
                    'connectPaths' => false,
                ]);

                return (new \chillerlan\QRCode\QRCode($options))->render($url);
            } catch (\Throwable) {
                return self::qrSvg($url);
            }
        });
    }

    private static function remember(string $key, callable $resolve): mixed
    {
        $request = request();
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, $resolve());
        }

        return $request->attributes->get($key);
    }
}
