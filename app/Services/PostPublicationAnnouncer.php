<?php

namespace App\Services;

use App\Jobs\DeliverUserNotification;
use App\Jobs\QueueNotificationRecipients;
use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;

/**
 * Bir yazı yayına girdiğinde takipçilere, kanal abonelerine ve etiket takipçilerine
 * "Yeni yazı yayınlandı" bildirimini kuyruğa alır. Hem anında yayında (PostController)
 * hem de zamanlanmış yazının yayın anında (posts:announce-scheduled) kullanılır.
 */
class PostPublicationAnnouncer
{
    /**
     * @return bool Bildirimler kuyruğa alınabildiyse true.
     */
    public function announce(Post $post, User $author, ?Post $quoteSource = null): bool
    {
        // Arkadaşlara özel yazıların başlığı herkese açık bildirimlerle dolaşmasın.
        if ($post->audience === 'friends') return true;

        $recipients = $this->recipients($post, $author);

        try {
            if ($quoteSource?->user && ! $quoteSource->user->is($author)) {
                Bus::dispatch(new DeliverUserNotification(
                    $quoteSource->user->id, 'posts', 'Yazın yorumla yeniden paylaşıldı',
                    $author->displayName().' yazını yorumlayarak yeniden paylaştı.',
                    route('posts.show', $post),
                ));
                $recipients = $recipients->reject(fn ($recipient) => $recipient->is($quoteSource->user));
            }

            $recipientIds = $recipients->unique('id')->pluck('id')->map(fn ($id) => (int) $id)
                ->reject(fn (int $id) => $id === (int) $author->id)->values()->all();
            if ($recipientIds !== []) {
                Bus::dispatch(new QueueNotificationRecipients(
                    'posts',
                    'Yeni yazı yayınlandı',
                    $author->displayName().' yeni bir yazı yayınladı: '.$post->title,
                    route('posts.show', $post),
                    recipientIds: $recipientIds,
                    senderName: $author->displayName(),
                    postId: (int) $post->id,
                ));
            }
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    /** @return Collection<int, User> */
    private function recipients(Post $post, User $author): Collection
    {
        $recipients = $author->followers()->get()->reject(fn ($recipient) => in_array((int) $author->id, array_map('intval', (array) data_get($recipient->notification_preferences, 'muted_authors', [])), true));

        if ($post->channel_id) {
            $channel = Channel::query()->find($post->channel_id);
            if ($channel) {
                $recipients = $recipients->merge($channel->subscribers()->get()->reject(fn ($recipient) => in_array((int) $channel->id, array_map('intval', (array) data_get($recipient->notification_preferences, 'muted_channels', [])), true)));
            }
        }

        // Etiket takipçileri (yetişkin içerikte yalnız 18+ içeriği açık olanlar).
        $tagIds = $post->tagRecords()->pluck('tags.id');
        if ($tagIds->isNotEmpty()) {
            $tagFollowers = User::query()
                ->whereHas('followedTags', fn ($query) => $query->whereIn('tags.id', $tagIds))
                ->when($post->is_adult, fn ($query) => $query->where('show_adult_content', true))
                ->whereNotIn('users.id', $author->blockedUsers()->select('users.id'))
                ->whereNotIn('users.id', $author->blockedByUsers()->select('users.id'))
                ->get();
            $recipients = $recipients->merge($tagFollowers);
        }

        return $recipients;
    }
}
