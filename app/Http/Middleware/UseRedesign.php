<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Yeni tasarımı açar ya da kapatır (config/redesign.php).
 *
 * Açıkken resources/views/redesign görünüm aramasının başına eklenir: view('posts.index') önce
 * redesign/posts/index.blade.php'ye bakar, yoksa eski görünümü kullanır. Her istekte yol listesi
 * baştan kurulur, böylece aynı süreçte art arda gelen istekler (testler) birbirini etkilemez.
 */
class UseRedesign
{
    /** @var array<int, string>|null */
    private static ?array $basePaths = null;

    public function handle(Request $request, Closure $next): Response
    {
        $choice = $this->choiceFromQuery($request);
        $active = self::activeFor($request, $choice);

        self::apply($active);

        $response = $next($request);

        if ($choice !== null) {
            $response->headers->setCookie(new Cookie(
                name: config('redesign.cookie'),
                value: $choice,
                expire: now()->addYear(),
                path: '/',
                domain: config('session.domain'),
                secure: (bool) config('session.secure', $request->isSecure()),
                httpOnly: true,
                raw: false,
                sameSite: config('session.same_site', 'lax'),
            ));
        }

        return $response;
    }

    public static function activeFor(Request $request, ?string $choice = null): bool
    {
        $active = (bool) config('redesign.enabled');

        if (config('redesign.preview')) {
            $preference = $choice ?? $request->cookies->get(config('redesign.cookie'));

            if ($preference === 'yeni') {
                $active = true;
            } elseif ($preference === 'eski') {
                $active = false;
            }
        }

        return $active;
    }

    public static function apply(bool $active): void
    {
        $finder = View::getFinder();

        if (! $finder instanceof FileViewFinder) {
            return;
        }

        self::$basePaths ??= array_values(array_filter(
            $finder->getPaths(),
            fn (string $path) => rtrim($path, '\\/') !== rtrim(config('redesign.path'), '\\/'),
        ));

        $finder->setPaths($active ? [config('redesign.path'), ...self::$basePaths] : self::$basePaths);
        $finder->flush();

        View::share('redesign', $active);
    }

    private function choiceFromQuery(Request $request): ?string
    {
        if (! config('redesign.preview')) {
            return null;
        }

        $value = $request->query(config('redesign.query'));

        return in_array($value, ['yeni', 'eski'], true) ? $value : null;
    }
}
