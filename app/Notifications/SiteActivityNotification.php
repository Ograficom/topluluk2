<?php

namespace App\Notifications;

use App\Models\NotificationSystemSetting;
use App\Models\MailSetting;
use App\Models\Post;
use App\Models\SiteSetting;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SiteActivityNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly ?string $sourceKey = null,
        public readonly ?string $category = null,
        public readonly ?string $senderName = null,
        public readonly ?string $mailSummary = null,
        public readonly ?int $postId = null,
    ) {}

    public function via(object $notifiable): array
    {
        // Administrative notifications are always kept in the Filament database inbox.
        if ($this->category === null) {
            return ['database', 'broadcast'];
        }

        $systemSettings = NotificationSystemSetting::current();
        if (! $systemSettings->enabled('enabled') || ! $systemSettings->enabled('categories.'.$this->category)) {
            return [];
        }

        $preferences = $notifiable->notification_preferences ?? [];
        $channels = [];

        $streamEnabled = $systemSettings->enabled('stream_enabled') && (bool) data_get($preferences, 'stream.'.$this->category, true);

        $legacyEmailDefault = match ($this->category) {
            'replies' => (bool) ($notifiable->notify_replies ?? true),
            'posts' => (bool) ($notifiable->notify_posts ?? true),
            'announcements' => (bool) ($notifiable->notify_announcements ?? true),
            default => true,
        };

        // SMTP settings are stored in the database; apply them on every request
        // because Filament's settings form only changes runtime config for its own request.
        $smtpEnabled = false;
        try {
            $mailSettings = MailSetting::current();
            $smtpEnabled = $mailSettings->enabled
                && filled($mailSettings->host)
                && filled($mailSettings->username)
                && filled($mailSettings->password);

            if ($smtpEnabled) {
                config([
                    'mail.default' => $mailSettings->mailer ?: 'smtp',
                    'mail.mailers.smtp.transport' => 'smtp',
                    'mail.mailers.smtp.scheme' => $mailSettings->scheme,
                    'mail.mailers.smtp.host' => $mailSettings->host,
                    'mail.mailers.smtp.port' => $mailSettings->port,
                    'mail.mailers.smtp.username' => $mailSettings->username,
                    'mail.mailers.smtp.password' => $mailSettings->password,
                    'mail.from.address' => $mailSettings->from_address,
                    'mail.from.name' => $mailSettings->from_name,
                ]);
            }

        } catch (Throwable $exception) {
            $smtpEnabled = false;
            Log::warning('SMTP configuration unavailable for notification.', ['exception' => $exception->getMessage()]);
        }

        $emailEnabled = $systemSettings->enabled('email_enabled')
            && $smtpEnabled
            && (bool) data_get($preferences, 'email.'.$this->category, $legacyEmailDefault);
        $pushEnabled = $systemSettings->enabled('push_enabled') && (bool) data_get($preferences, 'push.'.$this->category, $this->category === 'security');

        // The database row powers the in-site stream and is also the durable push event record.
        if ($streamEnabled || $pushEnabled) {
            $channels[] = 'database';
        }

        if ($streamEnabled) {
            $channels[] = 'broadcast';
        }

        if ($emailEnabled) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            ...FilamentNotification::make()
                ->title($this->title)
                ->body($this->message)
                ->actions([
                    Action::make('view')
                        ->label('Görüntüle')
                        ->button()
                        ->url($this->url)
                        ->markAsRead(),
                ])
                ->getDatabaseMessage(),
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'category' => $this->category,
            'source_key' => $this->sourceKey,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'category' => $this->category,
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $target = str_starts_with($this->url, 'http')
            ? $this->url
            : url('/'.ltrim($this->url, '/'));

        $siteSettings = SiteSetting::current();
        $siteName = filled($siteSettings?->brand_name) ? $siteSettings->brand_name : 'OgraFi';
        $logoUrl = filled($siteSettings?->brandLogoUrl())
            ? url($siteSettings->brandLogoUrl())
            : url('/assets/img/meta/pwa-icon-192.png');

        return (new MailMessage)
            ->subject($this->title.' — '.$siteName)
            ->view('emails.notifications.activity', [
                'recipientName' => $notifiable->displayName(),
                'senderName' => $this->senderName ?: 'OgraFi',
                // Özet verilmediyse bildirimin kendi metni gösterilir (genel "yeni etkinlik" yazısı yerine).
                'summary' => $this->mailSummary ?: ($this->message ?: 'Hesabında yeni bir etkinlik var.'),
                'sentAt' => now()->timezone(config('app.timezone'))->locale('tr')->translatedFormat('d F Y, H:i'),
                'target' => $target,
                'siteName' => $siteName,
                'logoUrl' => $logoUrl,
                'category' => $this->category,
                'notificationTitle' => $this->title,
                'post' => $this->mailPost(),
            ]);
    }

    /**
     * Yeni yazı e-postasındaki yazı kartı. Yayında olmayan, arkadaşlara özel ya da silinmiş yazıda null döner;
     * şablon o zaman düz bildirim düzenine geçer. 18+ yazının kapak görseli e-postaya konmaz.
     *
     * @return array{title: string, excerpt: ?string, cover: ?string, author: ?string, avatar: ?string, channel: ?string, reading: ?string}|null
     */
    private function mailPost(): ?array
    {
        if ($this->postId === null || $this->category !== 'posts') return null;

        try {
            $post = Post::query()->with(['user', 'channel'])->find($this->postId);
            if (! $post || ! $post->is_published || $post->audience === 'friends') return null;

            $absolute = fn (?string $url) => filled($url) ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
            $excerpt = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($post->excerpt ?: $post->meta_description))));
            $avatar = $post->user?->avatarUrl();

            return [
                'title' => (string) $post->title,
                'excerpt' => $excerpt !== '' ? Str::limit($excerpt, 180) : null,
                'cover' => $post->is_adult ? null : $absolute($post->coverImageUrl()),
                'author' => $post->user?->displayName(),
                // SVG varsayılan avatarlar çoğu e-posta istemcisinde görünmez.
                'avatar' => filled($avatar) && ! str_ends_with(strtolower((string) parse_url($avatar, PHP_URL_PATH)), '.svg') ? $absolute($avatar) : null,
                'channel' => $post->channel?->name,
                'reading' => \App\Support\ReadingTime::label($post),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
