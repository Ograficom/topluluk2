<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\SocialSharer;
use App\Services\XAccount;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/** Yeni yayınlanan yazıları Facebook ve X'te paylaşır. Anahtarı girilmemiş ağ atlanır. */
class ShareToSocial extends Command
{
    protected $signature = 'social:share {--check : Hiçbir şey paylaşmadan bağlı hesapları denetle}
        {--backlog : Daha önce yayınlanmış, henüz paylaşılmamış bütün yazıları da şimdi paylaş}
        {--wait=30 : backlog ile paylaşılan yazılar arasında beklenecek saniye}';

    protected $description = 'Yeni yazıları Facebook sayfasında ve X hesabında paylaşır';

    private const MAX_ATTEMPTS = 3;

    /** Eski yazılar topluca paylaşılmasın diye yalnız son birkaç saatin yazılarına bakılır. */
    private const WINDOW_HOURS = 3;

    public function handle(SocialSharer $sharer): int
    {
        $networks = $sharer->networks();
        if ($this->option('check')) return $this->check($sharer, $networks, app(XAccount::class));
        if ($networks === [] || ! Schema::hasTable('social_shares')) return self::SUCCESS;

        if ($this->option('backlog')) return $this->backlog($sharer, $networks);

        foreach ($networks as $network) {
            $post = $this->next($network);
            if ($post && $this->claim($post, $network)) $this->send($sharer, $network, $post);
        }

        return self::SUCCESS;
    }

    /** Eskiden yeniye bütün yazılar; bir ağ reddederse o ağda durulur, paylaşılmış yazılar yinelenmez. */
    private function backlog(SocialSharer $sharer, array $networks): int
    {
        DB::table('social_shares')->whereIn('network', $networks)->whereIn('status', ['retry', 'failed'])->delete();
        $active = $networks;
        $shared = 0;
        while ($active !== []) {
            foreach ($active as $index => $network) {
                $post = $this->next($network, false);
                if (! $post) {
                    unset($active[$index]);
                    continue;
                }
                if (! $this->claim($post, $network)) continue;
                if ($this->send($sharer, $network, $post)) {
                    $shared++;
                    continue;
                }
                $this->error("{$network}: durduruldu, kalan yazılar paylaşılmadı.");
                unset($active[$index]);
            }
            if ($active !== []) Sleep::for(max(5, (int) $this->option('wait')))->seconds();
        }
        $this->info("Toplam paylaşım: {$shared}");

        return self::SUCCESS;
    }

    /** Normal çalışmada ağ başına bir yazı paylaşılır. */
    private function next(string $network, bool $recentOnly = true): ?Post
    {
        return Post::query()->published()
            ->where('posts.audience', 'public')->where('is_draft', false)->where('is_adult', false)
            ->whereNull('advertisement_id')
            ->whereHas('user', fn ($user) => $user->whereIn('username', config('services.social.users')))
            ->when($recentOnly, fn ($query) => $query->where('published_at', '>=', now()->subHours(self::WINDOW_HOURS)))
            ->whereNotExists(fn (Builder $share) => $share->from('social_shares')
                ->whereColumn('social_shares.post_id', 'posts.id')->where('network', $network)
                ->where(fn (Builder $state) => $state->where('status', '<>', 'retry')
                    ->orWhere('social_shares.updated_at', '>', now()->subMinutes(15))))
            ->orderBy('published_at')->first();
    }

    /** Aynı anda çalışan iki işlem aynı yazıyı iki kez paylaşmasın. */
    private function claim(Post $post, string $network): bool
    {
        $new = DB::table('social_shares')->insertOrIgnore([
            'post_id' => $post->id, 'network' => $network, 'status' => 'sending', 'attempts' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $new === 1 || $this->row($post, $network)->where('status', 'retry')
            ->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]) === 1;
    }

    private function send(SocialSharer $sharer, string $network, Post $post): bool
    {
        try {
            $response = $sharer->share($network, $post);
        } catch (ConnectionException) {
            // Paylaşım karşıya ulaşmış olabilir; iki kez çıkmaması için yeniden denenmez.
            $this->finish($post, $network, ['status' => 'unknown', 'error' => 'Bağlantı kesildi, paylaşımın çıkıp çıkmadığı bilinmiyor.']);
            $this->error("{$network}: bağlantı kesildi, paylaşım çıkmış olabilir: {$post->title}");

            return false;
        } catch (\RuntimeException $exception) {
            // Anahtar alınamadı; paylaşım isteği hiç gönderilmedi.
            $this->reject($post, $network, $exception->getMessage(), true);

            return false;
        }

        $id = $network === 'facebook' ? $response->json('id') : $response->json('data.id');
        if ($response->successful() && filled($id)) {
            $this->finish($post, $network, ['status' => 'sent', 'external_id' => (string) $id, 'error' => null]);
            $this->info("{$network}: {$post->title}");

            return true;
        }

        $this->reject($post, $network, $this->reason($response), $response->clientError());

        return false;
    }

    private function reject(Post $post, string $network, string $error, bool $retryable): void
    {
        $error = Str::limit($error, 480);
        $retry = $retryable && (int) $this->row($post, $network)->value('attempts') < self::MAX_ATTEMPTS;
        $this->finish($post, $network, ['status' => $retry ? 'retry' : 'failed', 'error' => $error]);
        logger()->warning('Sosyal medya paylaşımı yapılamadı.', ['network' => $network, 'post_id' => $post->id, 'error' => $error]);
        $this->error("{$network}: {$error}");
    }

    private function check(SocialSharer $sharer, array $networks, XAccount $xAccount): int
    {
        $ok = true;
        foreach (['facebook', 'x'] as $network) {
            if (! in_array($network, $networks, true)) {
                $this->line("{$network}: ".($network === 'x' && $xAccount->configured()
                    ? 'anahtarlar girilmiş ama hesap bağlanmamış (social:connect-x)' : 'anahtar girilmemiş, kapalı'));
                continue;
            }
            try {
                $response = $sharer->account($network);
                $name = $network === 'facebook' ? $response->json('name') : $response->json('data.username');
                if ($network === 'facebook' && $response->successful() && blank($response->json('access_token'))) {
                    $ok = false;
                    $this->error('facebook: sayfa görülüyor ama paylaşım izni yok; sistem kullanıcısına sayfayı ata ve pages_manage_posts iznini ver');
                    continue;
                }
                if ($response->successful() && filled($name)) {
                    $this->info("{$network}: bağlı hesap {$name}");
                    continue;
                }
                $error = $this->reason($response);
            } catch (ConnectionException) {
                $error = 'bağlantı kurulamadı';
            } catch (\RuntimeException $exception) {
                $error = $exception->getMessage();
            }
            $ok = false;
            $this->error("{$network}: {$error}");
        }
        if (! Schema::hasTable('social_shares')) {
            $ok = false;
            $this->error('social_shares tablosu yok; önce php artisan migrate çalıştırılmalı.');
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function reason(\Illuminate\Http\Client\Response $response): string
    {
        $text = $response->json('error.message') ?? $response->json('detail') ?? $response->json('title') ?? 'bilinmeyen hata';

        return Str::limit('HTTP '.$response->status().' '.(is_string($text) ? $text : 'bilinmeyen hata'), 480);
    }

    private function row(Post $post, string $network): Builder
    {
        return DB::table('social_shares')->where('post_id', $post->id)->where('network', $network);
    }

    private function finish(Post $post, string $network, array $values): void
    {
        $this->row($post, $network)->update($values + ['updated_at' => now()]);
    }
}
