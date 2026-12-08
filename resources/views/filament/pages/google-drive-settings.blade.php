<x-filament-panels::page>
    @if (session('status')) <x-filament::section><p class="text-sm text-success-600">{{ session('status') }}</p></x-filament::section> @endif
    @if ($errors->has('drive')) <x-filament::section><p class="text-sm text-danger-600">{{ $errors->first('drive') }}</p></x-filament::section> @endif
    <x-filament::section heading="Google Drive bağlantısı" description="Kişisel Google hesabını OgraFi'ye bağla.">
        <div class="space-y-3 text-sm">
            <div class="flex items-center justify-between"><span>Bağlantı durumu</span>
                @if ($connection?->isConnected()) <x-filament::badge color="success">Bağlı</x-filament::badge> @else <x-filament::badge color="warning">Bağlı değil</x-filament::badge> @endif
            </div>
            @if ($connection?->isConnected())
                <p><strong>Hesap:</strong> {{ $connection->account_email }}</p>
                <p><strong>Ana klasör ID:</strong> <code>{{ $connection->root_folder_id }}</code></p>
                @if ($connection->root_folder_id)
                    <x-filament::button tag="a" href="{{ 'https://drive.google.com/drive/folders/'.rawurlencode($connection->root_folder_id) }}" target="_blank" rel="noopener noreferrer" color="gray">Google Drive'da yedekleri aç</x-filament::button>
                @endif
                <form method="POST" action="{{ route('admin.google-drive.disconnect') }}">@csrf @method('DELETE')
                    <x-filament::button color="danger" type="submit">Bağlantıyı kaldır</x-filament::button>
                </form>
            @else
                <p class="text-gray-500">Bağlantı sırasında Drive içinde OGRAFI_STORAGE klasörü oluşturulur.</p>
                @if ($enabled)
                    <x-filament::button tag="a" href="{{ route('admin.google-drive.connect') }}" icon="heroicon-o-cloud-arrow-up">Google hesabını bağla</x-filament::button>
                @else
                    <p>Google Drive entegrasyonu kapalı. Sunucu yapılandırmasından etkinleştirin.</p>
                @endif
            @endif
        </div>
    </x-filament::section>
    <x-filament::section heading="Yedekleme durumu">
        <div class="space-y-3 text-sm">
            <p><strong>Entegrasyon:</strong> {{ $enabled ? 'Etkin' : 'Kapalı' }}</p>
            <p><strong>Otomatik sistem ve medya yedeği:</strong> {{ $enabled && config('google-drive.system_backup_enabled') ? 'Etkin' : 'Kapalı' }}</p>
            <p><strong>Otomatik veritabanı yedeği:</strong> {{ $enabled && config('google-drive.backup_enabled') ? 'Etkin' : 'Kapalı' }}</p>
            <p><strong>Eski yedeklerin otomatik silinmesi:</strong> {{ $enabled && config('google-drive.backup_enabled') && config('google-drive.prune_enabled') ? 'Etkin' : 'Kapalı' }}</p>
            <p><strong>Saklama süresi:</strong> {{ max(1, (int) config('google-drive.backup_retention', 30)) }} gün</p>
            <p><strong>Veritabanı:</strong> 02:00 / <strong>Sistem ve medya:</strong> 03:00 / <strong>Temizlik:</strong> 02:30 (Türkiye saati)</p>
            @if ($connection?->last_checked_at)
                <p><strong>Son başarılı veritabanı yedeği:</strong> {{ $connection->last_checked_at->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}</p>
            @endif
            @if ($connection?->last_error)
                <p class="text-danger-600">Son işlemde hata oluştu. Sunucu kayıtlarını kontrol edin.</p>
            @endif
            <p>Otomatik silmeyi açmadan önce ayrı bir test veritabanına geri yükleme doğrulanmalıdır.</p>
        </div>
    </x-filament::section>
    <x-filament::section heading="Sistem yedeği kapsamı" description="Veritabanından ayrı, şifreli tar.gz.enc arşivi">
        <ul class="list-disc space-y-1 ps-5 text-sm">
            <li>Profil ve kapak fotoğrafları, gönderi görselleri, videolar, GIF ve yüklenen belgeler (proje içindeki dosyalar).</li>
            <li>Proje kaynak kodu, public ve storage/app dosyaları, .env ve belirlenen Nginx ayarları.</li>
            <li>Vendor, node_modules, Git geçmişi, loglar, geçici yedekler ve önbellekler dahil değildir. Sembolik bağlantıların dış hedefleri takip edilmez.</li>
            <li>Sistem arşivleri otomatik silinmez; Drive kotasını kontrol edin.</li>
            <li>Arşivleri açabilmek için mevcut APP_KEY'i Drive dışında güvenli bir yerde saklayın.</li>
        </ul>
    </x-filament::section>
    <x-filament::section heading="Depolama güvenliği">
        <ul class="list-disc space-y-1 ps-5 text-sm text-gray-600">
            <li>Mevcut local/public dosyalar değiştirilmez.</li><li>Canlı MariaDB sunucuda kalır; yedekleri Drive'a aktarılır.</li>
            <li>OAuth tokenları Laravel şifrelemesiyle saklanır. APP_KEY korunmalıdır.</li><li>Test modundaki OAuth izinleri kalıcı üretim bağlantısı için uygun olmayabilir.</li>
        </ul>
    </x-filament::section>
</x-filament-panels::page>
