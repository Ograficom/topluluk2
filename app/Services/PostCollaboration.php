<?php

namespace App\Services;

use App\Jobs\DeliverUserNotification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PostCollaboration
{
    public static function limit(User $owner): int
    {
        return $owner->isPro() ? 4 : 1;
    }

    public static function eligible(Post $post): bool
    {
        return $post->audience !== 'friends' && !$post->advertisement_id && !$post->quoted_post_id && $post->is_published
            && !$post->is_spam && (!$post->published_at || $post->published_at->lte(now()));
    }

    public static function blocked(User $a, User $b): bool
    {
        return $a->blockedUsers()->whereKey($b->id)->exists()
            || $a->blockedByUsers()->whereKey($b->id)->exists();
    }

    public function resolve(User $owner, ?string $input): Collection
    {
        $names = collect(preg_split('/[\s,;]+/u', trim((string) $input), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($name) => ltrim($name, '@'))->unique()->values();
        if ($names->count() > self::limit($owner)) $this->reject('Ortak yazar sınırına ulaştın.');
        $users = collect();
        foreach ($names as $name) {
            $user = User::query()->where('username', $name)->whereNotNull('email_verified_at')->first();
            if (!$user || $user->is($owner) || self::blocked($owner, $user)) {
                $this->reject('Davet edilebilecek bir kullanıcı bulunamadı.');
            }
            $users->push($user);
        }
        return $users->unique('id')->values();
    }

    /** Called inside the post creation transaction, or under a locked post row. */
    public function attach(Post $post, User $owner, Collection $users): array
    {
        abort_unless($owner->id === (int) $post->user_id && self::eligible($post), 403);
        $existing = $post->collaborators()->pluck('users.id')->map(fn ($id) => (int) $id);
        $new = $users->reject(fn (User $user) => $existing->contains((int) $user->id));
        if ($existing->count() + $new->count() > self::limit($owner)) $this->reject('Ortak yazar sınırına ulaştın.');
        foreach ($new as $user) {
            if (self::blocked($owner, $user)) $this->reject('Davet edilebilecek bir kullanıcı bulunamadı.');
            $post->collaborators()->attach($user->id);
        }
        return $new->pluck('id')->all();
    }

    public function notify(Post $post, array $ids): void
    {
        foreach ($ids as $id) {
            try {
                DeliverUserNotification::dispatch((int) $id, 'mentions', 'Ortak gönderi daveti',
                    $post->user->displayName().' seni ortak yazar olarak davet etti.',
                    route('collaborations.index'));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['collaborators' => $message]);
    }
}
