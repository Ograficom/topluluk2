<?php

namespace App\Livewire;

use Filament\Livewire\DatabaseNotifications;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\View\View;

/** Yönetim panelinin bildirim kutusu; davranışı Filament'ten, görünümü sitedeki bildirim kutusundan gelir. */
class AdminNotifications extends DatabaseNotifications
{
    /** Bildirimin kaynağı ya da türü => simge (App\Support\RedesignIcons). */
    private const ICONS = [
        'comment' => 'message-circle', 'advertisement' => 'megaphone', 'account-deletion' => 'user-x', 'post-report' => 'flag', 'support-ticket' => 'message-square',
        'replies' => 'message-circle', 'likes' => 'heart', 'posts' => 'file-text', 'followers' => 'user-plus', 'messages' => 'message-square', 'mentions' => 'at-sign', 'security' => 'shield-check',
    ];

    #[Unexposed]
    public function render(): View
    {
        $rows = $this->getNotificationsQuery()->latest()->limit(50)->get()->map(function ($notification): array {
            $body = trim((string) data_get($notification->data, 'message', data_get($notification->data, 'body')));

            return [
                'id' => $notification->id,
                'unread' => $notification->unread(),
                'icon' => self::ICONS[strtok((string) data_get($notification->data, 'source_key'), ':') ?: ''] ?? self::ICONS[(string) data_get($notification->data, 'category')] ?? 'bell',
                'title' => (string) data_get($notification->data, 'title', 'Yeni bildirim'),
                // Başlığı olmayan kayıtların eski bildirimleri ":" ile bitiyor.
                'body' => str_ends_with($body, ':') ? rtrim($body, ': ').'.' : $body,
                'date' => $notification->created_at,
            ];
        });

        return view('filament.components.admin-notifications', ['rows' => $rows, 'unread' => $this->getUnreadNotificationsCount()]);
    }
}
