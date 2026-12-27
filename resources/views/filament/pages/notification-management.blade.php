<x-filament-panels::page>
    <div class="notification-center-page grid gap-5">
        <section class="notification-panel notification-push-panel rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Push altyapısı</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Arka plan tarayıcı bildirimleri için HTTPS, VAPID anahtarları ve cihaz aboneliği gerekir.</p>
                </div>
                @if ($pushConfigured)
                    <x-filament::badge color="success">VAPID yapılandırıldı</x-filament::badge>
                @else
                    <x-filament::badge color="warning">VAPID yapılandırılmadı</x-filament::badge>
                @endif
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                <span class="rounded-lg bg-gray-100 px-3 py-2 dark:bg-gray-800">Kayıtlı cihaz: <strong>{{ number_format($registeredDevicesCount) }}</strong></span>
                <a class="font-medium text-primary-600 hover:underline dark:text-primary-400" href="{{ \App\Filament\Pages\MailSettings::getUrl() }}">SMTP ayarlarını yönet</a>
            </div>
            <div class="notification-info mt-4 rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                @if ($pushConfigured)
                    VAPID anahtarları bulundu. Kullanıcıların Ayarlar → Bildirim Tercihleri alanından cihazlarını ayrıca kaydetmesi gerekir.
                @else
                    Sunucuda <code>php artisan webpush:generate-keys</code> komutunu çalıştırın ve üretilen anahtarları .env dosyasına ekleyin. Özel anahtar yönetim panelinde gösterilmez.
                @endif
            </div>
        </section>

        <form wire:submit="save" class="notification-settings-form grid gap-4">
            {{ $this->form }}
            <div class="notification-save-row flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700">
                <x-filament::button type="submit" icon="heroicon-o-check">Bildirim ayarlarını kaydet</x-filament::button>
            </div>
        </form>

        <section class="notification-panel rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <div class="notification-section-heading">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">Site duyurusu gönder</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Tüm kullanıcılara duyuru bildirimi oluşturur. E-posta ve Push gönderimleri, sistem ayarları ile kullanıcıların kendi tercihlerine göre yapılır.</p>
            </div>
            <form wire:submit="sendAnnouncement" class="notification-announcement-form">
                <div class="notification-announcement-field">
                    <label for="announcementTitle">Duyuru başlığı</label>
                    <input id="announcementTitle" type="text" wire:model="announcementTitle" maxlength="180" required class="notification-input w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" placeholder="Önemli site duyurusu">
                    @error('title') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div class="notification-announcement-field">
                    <label for="announcementMessage">Duyuru metni</label>
                    <textarea id="announcementMessage" wire:model="announcementMessage" rows="4" maxlength="5000" required class="notification-input w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" placeholder="Kullanıcılara iletilecek duyuru..."></textarea>
                    @error('message') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div class="notification-announcement-actions">
                    <x-filament::button type="submit" icon="heroicon-o-megaphone" wire:confirm="Duyuruyu tüm kullanıcılara göndermek istediğinize emin misiniz?">Duyuruyu gönder</x-filament::button>
                </div>
            </form>
        </section>

        <section class="notification-panel notification-table-panel overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-5 dark:border-gray-700">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Son bildirimler</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kullanıcılara oluşturulan son 50 site içi bildirim.</p>
                </div>
                <x-filament::button color="gray" outlined icon="heroicon-o-arrow-path" wire:click="refreshNotifications">Yenile</x-filament::button>
            </div>

            @if (count($recentNotifications))
                <div class="overflow-x-auto">
                    <table class="notification-table w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Bildirim</th>
                                <th class="px-5 py-3 font-medium">Alıcı</th>
                                <th class="px-5 py-3 font-medium">Tür</th>
                                <th class="px-5 py-3 font-medium">Durum</th>
                                <th class="px-5 py-3 font-medium">Tarih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($recentNotifications as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</div>
                                        <div class="mt-1 max-w-md truncate text-xs text-gray-500">{{ $item['message'] }}</div>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="text-gray-800 dark:text-gray-200">{{ $item['recipient'] }}</div>
                                        <div class="text-xs text-gray-500">{{ $item['email'] }}</div>
                                    </td>
                                    <td class="px-5 py-3"><x-filament::badge color="gray">{{ $item['category'] }}</x-filament::badge></td>
                                    <td class="px-5 py-3">
                                        @if ($item['is_read'])
                                            <x-filament::badge color="success">Okundu</x-filament::badge>
                                        @else
                                            <x-filament::badge color="warning">Okunmadı</x-filament::badge>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-xs text-gray-500">{{ $item['created_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="notification-empty p-10 text-center text-sm text-gray-500">Henüz bildirim kaydı bulunmuyor.</div>
            @endif
        </section>

        <section class="notification-panel rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">Test bildirimi</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Oturum açmış yönetici hesabına test bildirimi gönderir. Kullanıcının güvenlik bildirimi tercihi ve global kanal ayarları uygulanır.</p>
            <div class="mt-4">
                <x-filament::button wire:click="sendTest" icon="heroicon-o-paper-airplane" color="gray">Kendime test bildirimi gönder</x-filament::button>
            </div>
        </section>
    </div>

    <style>
        .notification-center-page {
            display: grid;
            gap: 24px;
            color: var(--og-ink);
        }

        /* This view has its own layout rules so it does not depend on Tailwind
           generating utility classes from dynamically discovered Blade files. */
        .notification-center-page > .notification-panel {
            box-sizing: border-box;
            padding: 24px;
        }

        .notification-center-page > .notification-table-panel {
            padding: 0;
        }

        .notification-center-page .notification-push-panel {
            box-sizing: border-box;
            padding: 25px 27px;
        }

        .notification-center-page .notification-announcement-form {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
            margin-top: 22px;
        }

        .notification-center-page .notification-announcement-field {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
            min-width: 0;
        }

        .notification-center-page .notification-announcement-field > label {
            display: block;
            margin: 0;
            color: var(--og-ink);
            font-size: 13px;
            font-weight:500;
            line-height: 1.5;
        }

        .notification-center-page .notification-announcement-field .notification-input {
            display: block;
            width: 100%;
            max-width: none;
            box-sizing: border-box;
        }

        .notification-center-page .notification-announcement-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding-top: 2px;
        }

        .notification-center-page .notification-table-panel > div:first-child {
            padding: 20px 24px;
        }

        .notification-center-page .notification-table th,
        .notification-center-page .notification-table td {
            padding: 13px 20px;
        }

        .notification-center-page .notification-empty {
            padding: 38px 24px;
            text-align: center;
        }

        .notification-center-page > .notification-panel:not(.notification-table-panel) + .notification-panel {
            margin-top: 0;
        }

        .notification-center-page .notification-panel,
        .notification-center-page .notification-section {
            position: relative;
            overflow: hidden;
            border:0;
            border-radius:20px;
            background: var(--og-card);
            box-shadow:none;
        }

        .notification-center-page .notification-panel:hover,
        .notification-center-page .notification-section:hover {
            border-color: var(--og-line) !important;
            box-shadow: 0 8px 24px rgb(15 23 42 / 6%);
        }

        .notification-center-page .notification-push-panel {
            padding: 25px 27px;
            border-color: var(--og-line) !important;
            background:var(--og-card);
        }

        .notification-center-page .notification-push-panel::before {
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: var(--og-accent);
            content: "";
        }

        .notification-center-page .notification-push-panel h2,
        .notification-center-page .notification-section .fi-section-header-heading {
            color: var(--og-ink);
            font-size: 15px;
            font-weight:500;
            letter-spacing: -.015em;
        }

        .notification-center-page .notification-push-panel p,
        .notification-center-page .notification-section .fi-section-header-description {
            color: var(--og-muted);
            line-height: 1.65;
        }

        .notification-center-page .notification-info {
            border: 1px solid var(--og-line);
            border-radius: 11px;
            background: var(--og-soft);
            line-height: 1.75;
            padding: 13px 16px;
        }

        .notification-center-page .notification-info code {
            border: 1px solid var(--og-line);
            border-radius: 6px;
            background: var(--og-card);
            padding: 3px 7px;
            color: var(--og-accent);
            font-size: .86em;
        }

        .notification-center-page .notification-section {
            border-radius:20px;
        }

        .notification-center-page .notification-section .fi-section-header {
            min-height: 76px;
            padding: 19px 23px;
            border-bottom: 1px solid var(--og-line);
            background:var(--og-card);
        }

        .notification-center-page .notification-section .fi-section-header-icon {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border: 1px solid var(--og-line);
            border-radius: 11px;
            background: var(--og-soft);
            color: var(--og-accent);
        }

        .notification-center-page .notification-section .fi-section-content {
            padding: 19px 22px 22px;
        }

        .notification-center-page .notification-section .fi-fo-field-wrp {
            min-height: 58px;
            border: 1px solid var(--og-line);
            border-radius: 11px;
            background: var(--og-card);
            padding: 13px 15px;
            transition: border-color .16s ease, background .16s ease, box-shadow .16s ease;
        }

        .notification-center-page .notification-section .fi-fo-field-wrp:hover {
            border-color: var(--og-line);
            background: var(--og-soft);
        }

        .notification-center-page .notification-section .fi-fo-field-wrp-label {
            color: var(--og-ink);
            font-size: 13px;
            font-weight:500;
        }

        .notification-center-page .notification-section .fi-toggle {
            --toggle-color: #3478ee;
        }

        .notification-center-page .notification-section--general .fi-fo-field-wrp {
            min-height: 68px;
            background: var(--og-soft);
        }

        .notification-center-page .notification-section--channels .fi-section-content,
        .notification-center-page .notification-section--types .fi-section-content {
            display: grid;
            gap: 12px;
        }

        .notification-center-page .notification-input {
            min-height: 46px;
            border: 1px solid var(--og-line);
            border-radius: 10px;
            background-color: var(--og-card);
            padding: 11px 14px;
            color: var(--og-ink);
            font-size: 14px;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .notification-center-page textarea.notification-input {
            min-height: 120px;
            resize: vertical;
        }

        .notification-center-page .notification-input:focus {
            border-color: var(--og-accent);
            box-shadow: 0 0 0 4px rgb(52 120 238 / 12%);
        }

        .notification-center-page .notification-save-row {
            border-color: var(--og-line);
            padding-top: 18px;
        }

        .notification-center-page .notification-save-row button {
            min-height: 43px;
            border-radius: 10px;
            padding-inline: 19px;
            font-weight:500;
        }

        .notification-center-page .notification-table thead th {
            background: var(--og-soft);
            color: var(--og-muted);
            font-size:12px;
            font-weight:500;
            letter-spacing: .06em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .notification-center-page .notification-table tbody tr {
            transition: background-color .15s ease;
        }

        .notification-center-page .notification-table tbody tr:hover {
            background: var(--og-soft);
        }

        .notification-center-page .notification-empty {
            background: var(--og-card);
        }

        .notification-center-page .notification-section--channels .fi-sc,
        .notification-center-page .notification-section--types .fi-sc {
            gap: 12px;
        }

        @media (max-width: 767px) {
            .notification-center-page {
                gap: 15px;
            }

            .notification-center-page > .notification-panel,
            .notification-center-page .notification-push-panel {
                padding: 17px;
            }

            .notification-center-page > .notification-table-panel {
                padding: 0;
            }

            .notification-center-page .notification-announcement-form {
                gap: 15px;
                margin-top: 17px;
            }

            .notification-center-page .notification-announcement-actions {
                justify-content: stretch;
            }

            .notification-center-page .notification-announcement-actions button {
                width: 100%;
                justify-content: center;
            }

            .notification-center-page .notification-table-panel > div:first-child {
                padding: 16px;
            }

            .notification-center-page .notification-table th,
            .notification-center-page .notification-table td {
                padding: 11px 14px;
            }

            .notification-center-page .notification-panel,
            .notification-center-page .notification-push-panel {
                border-radius: 12px !important;
                padding: 17px;
            }

            .notification-center-page .notification-section .fi-section-header {
                padding: 15px 16px;
            }

            .notification-center-page .notification-section .fi-section-content {
                padding: 15px;
            }

            .notification-center-page .notification-save-row {
                justify-content: stretch;
            }

            .notification-center-page .notification-save-row button {
                width: 100%;
                justify-content: center;
            }
        }

        .dark .notification-center-page {
            color: var(--og-ink);
        }

        .dark .notification-center-page .notification-panel,
        .dark .notification-center-page .notification-section {
            border-color: var(--og-line) !important;
            background: var(--og-card);
        }

        .dark .notification-center-page .notification-push-panel {
            border-color: var(--og-line) !important;
            background:var(--og-card);
        }

        .dark .notification-center-page .notification-push-panel h2,
        .dark .notification-center-page .notification-section .fi-section-header-heading {
            color: var(--og-ink);
        }

        .dark .notification-center-page .notification-push-panel p,
        .dark .notification-center-page .notification-section .fi-section-header-description {
            color: var(--og-muted);
        }

        .dark .notification-center-page .notification-info {
            border-color: var(--og-line);
            background: var(--og-chip);
            color: var(--og-ink);
        }

        .dark .notification-center-page .notification-info code {
            border-color: var(--og-line);
            background: #13233a;
            color: var(--og-accent);
        }

        .dark .notification-center-page .notification-section .fi-section-header {
            border-color: var(--og-line);
            background:var(--og-card);
        }

        .dark .notification-center-page .notification-section .fi-section-header-icon {
            border-color: var(--og-line);
            background: var(--og-chip);
            color: var(--og-accent);
        }

        .dark .notification-center-page .notification-section .fi-fo-field-wrp {
            border-color: var(--og-line);
            background: var(--og-card);
        }

        .dark .notification-center-page .notification-section .fi-fo-field-wrp:hover {
            border-color: var(--og-line);
            background: var(--og-chip);
        }

        .dark .notification-center-page .notification-section .fi-fo-field-wrp-label {
            color: var(--og-ink);
        }

        .dark .notification-center-page .notification-section--general .fi-fo-field-wrp {
            background: var(--og-chip);
        }

        .dark .notification-center-page .notification-input {
            border-color: var(--og-line);
            background: var(--og-card);
            color: var(--og-ink);
        }

        .dark .notification-center-page .notification-save-row {
            border-color: var(--og-line);
        }

        .dark .notification-center-page .notification-table thead th {
            background: var(--og-chip);
            color: var(--og-muted);
        }

        .dark .notification-center-page .notification-table tbody tr:hover {
            background: var(--og-chip);
        }

        .dark .notification-center-page .notification-empty {
            background: var(--og-card);
        }
    </style>
</x-filament-panels::page>
