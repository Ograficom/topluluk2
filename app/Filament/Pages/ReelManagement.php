<?php

namespace App\Filament\Pages;

use App\Models\Reel;
use App\Models\ReelSource;
use App\Models\User;
use App\Services\ReelImporter;
use App\Support\ReelFeed;
use App\Support\ReelLink;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\WithPagination;
use Throwable;

class ReelManagement extends Page
{
    use WithPagination;

    protected static ?string $navigationLabel = 'Reels';
    protected static ?string $title = 'Reels';
    protected static ?string $slug = 'reels';
    protected static ?int $navigationSort = 2;
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;
    protected string $view = 'filament.pages.reel-management';

    public string $reelUrl = '';
    public string $platform = 'youtube';
    public string $channel = '';
    public string $accessToken = '';
    public string $clientKey = '';
    public string $clientSecret = '';
    /** @var array<int,string> Kaynak bazında girilen yeni anahtarlar; kayıtlı anahtar tarayıcıya hiç gönderilmez. */
    public array $newTokens = [];
    /** @var array<int,string> Otomatik bulunamayan YouTube kanal kimlikleri. */
    public array $channelIds = [];

    /** @var array<int,string> Kanal bazında seçilen Ografi profili (kullanıcı adı). */
    public array $sourceProfiles = [];
    public string $profile = '';

    public function mount(): void
    {
        $this->profile = (string) ((ReelFeed::defaultUser() ?? auth()->user())?->publicUsername() ?? '');
        if (! $this->ready()) return;
        $this->sourceProfiles = ReelSource::query()->with('user')->get()
            ->mapWithKeys(fn (ReelSource $source) => [$source->id => (string) ($source->user ?? ReelFeed::defaultUser())?->publicUsername()])->all();
    }

    private function profileId(string $username, string $field): ?int
    {
        $username = ltrim(trim($username), '@');
        $id = $username === '' ? null : User::query()->where('username', $username)->value('id');
        // Eski hesapların kullanıcı adı e-posta olabilir; sitede yalnız @ öncesi görünür.
        if (! $id && preg_match('/\A[\w.+-]+\z/', $username)) {
            $matches = User::query()->where('username', 'like', addcslashes($username, '%_\\').'@%')->limit(2)->pluck('id');
            $id = $matches->count() === 1 ? $matches->first() : null;
        }
        if (! $id) $this->addError($field, 'Bu kullanıcı adında bir Ografi üyesi yok.');

        return $id;
    }

    public function saveProfile(int $id): void
    {
        $this->resetErrorBag();
        $userId = $this->profileId((string) ($this->sourceProfiles[$id] ?? ''), 'sourceProfiles.'.$id);
        if (! $userId) return;
        ReelSource::query()->findOrFail($id)->update(['user_id' => $userId]);
        Notification::make()->title('Profil kaydedildi.')->body('Bu kanaldan gelen bütün reels artık bu profille görünüyor.')->success()->send();
    }

    /** Sunucuda migration çalışmadıysa sayfa hata vermez; kurulum düğmesi gösterilir. */
    public function ready(): bool
    {
        return Schema::hasColumn('reel_sources', 'user_id') && Schema::hasColumn('reels', 'user_id');
    }

    public function installTables(): void
    {
        try {
            Artisan::call('migrate', ['--path' => [
                'database/migrations/2026_12_27_080000_create_reels_tables.php',
                'database/migrations/2026_12_27_090000_add_user_to_reels.php',
                'database/migrations/2026_12_28_070000_create_reel_likes_and_comments_tables.php',
                'database/migrations/2026_12_28_080000_add_replies_to_reel_comments.php',
                'database/migrations/2026_12_28_110000_add_emoji_to_reel_likes.php',
                'database/migrations/2026_12_28_120000_add_emoji_to_reel_comment_likes.php',
                'database/migrations/2026_12_30_060000_create_reel_bookmarks_table.php',
                'database/migrations/2026_12_30_070000_add_folder_to_reel_bookmarks.php',
            ], '--force' => true]);
        } catch (Throwable $exception) {
            report($exception);
        }
        $ready = $this->ready();
        Notification::make()->title($ready ? 'Reels hazır.' : 'Tablolar kurulamadı')
            ->body($ready ? null : 'Sunucuda "php artisan migrate --force" komutunu çalıştırın. Ayrıntı: storage/logs/laravel.log')
            ->status($ready ? 'success' : 'danger')->send();
    }

    public function addReel(ReelImporter $importer): void
    {
        $this->resetErrorBag();
        if (! $userId = $this->profileId($this->profile, 'profile')) return;
        try {
            $reel = $importer->addFromUrl(Str::limit($this->reelUrl, 2048, ''), $userId);
        } catch (\RuntimeException $exception) {
            // Yalnız kendi iletilerimiz gösterilir (veritabanı hatası da RuntimeException'dan türer).
            $own = $exception::class === \RuntimeException::class;
            if (! $own) report($exception);
            $this->addError('reelUrl', $own ? $exception->getMessage() : 'Reels kaydedilemedi. Biraz sonra yeniden deneyin.');
            return;
        }
        $this->reelUrl = '';
        Notification::make()->title('Reels yayında')->body($reel->title ?: ReelLink::PLATFORMS[$reel->platform].' videosu akışa eklendi.')->success()->send();
    }

    public function addSource(ReelImporter $importer): void
    {
        $this->resetErrorBag();
        $handle = ReelImporter::normalizeHandle($this->platform, $this->channel);
        $needsToken = in_array($this->platform, ['instagram', 'facebook', 'x'], true);
        $data = Validator::make([
            'platform' => $this->platform, 'channel' => $handle, 'accessToken' => trim($this->accessToken),
            'clientKey' => trim($this->clientKey), 'clientSecret' => trim($this->clientSecret),
        ], [
            'platform' => ['required', Rule::in(array_keys(ReelLink::PLATFORMS))],
            'channel' => ['required', 'string', 'max:150', Rule::unique('reel_sources', 'handle')->where('platform', $this->platform)],
            'accessToken' => [Rule::requiredIf($needsToken), 'nullable', 'string', 'max:2000'],
            'clientKey' => ['required_if:platform,tiktok', 'nullable', 'string', 'max:200'],
            'clientSecret' => ['required_if:platform,tiktok', 'nullable', 'string', 'max:200'],
        ], [
            'channel.required' => 'Geçerli bir kanal adresi ya da kullanıcı adı girin.',
            'channel.unique' => 'Bu kanal zaten eklenmiş.',
            'accessToken.required' => 'Bu platform için erişim anahtarı gerekli.',
            'clientKey.required_if' => 'TikTok uygulamasının Client key değerini girin.',
            'clientSecret.required_if' => 'TikTok uygulamasının Client secret değerini girin.',
        ])->validate();

        if (! $userId = $this->profileId($this->profile, 'profile')) return;

        $source = ReelSource::query()->create([
            'user_id' => $userId,
            'platform' => $data['platform'],
            'handle' => $data['channel'],
            'access_token' => $this->platform === 'tiktok' ? null : ($data['accessToken'] ?: null),
            'client_key' => $this->platform === 'tiktok' ? $data['clientKey'] : null,
            'client_secret' => $this->platform === 'tiktok' ? $data['clientSecret'] : null,
            'is_active' => true,
        ]);
        $this->sourceProfiles[$source->id] = ltrim(trim($this->profile), '@');
        $this->reset('channel', 'accessToken', 'clientKey', 'clientSecret');

        if ($source->needsTikTokLogin()) {
            Notification::make()->title('Kanal kaydedildi')->body('Şimdi listeden "TikTok hesabını bağla" düğmesine basın.')->warning()->persistent()->send();
            return;
        }
        $this->fetch($source, $importer, 'Kanal eklendi');
    }

    public function refreshSource(int $id, ReelImporter $importer): void
    {
        $this->fetch(ReelSource::query()->findOrFail($id), $importer, 'Kanal güncellendi');
    }

    public function saveToken(int $id, ReelImporter $importer): void
    {
        $this->resetErrorBag();
        $token = trim((string) ($this->newTokens[$id] ?? ''));
        if ($token === '' || strlen($token) > 2000) {
            $this->addError('newTokens.'.$id, 'Geçerli bir erişim anahtarı girin.');
            return;
        }
        $source = ReelSource::query()->findOrFail($id);
        $source->forceFill(['access_token' => $token, 'token_expires_at' => null])->save();
        unset($this->newTokens[$id]);
        $this->fetch($source, $importer, 'Anahtar kaydedildi');
    }

    public function saveChannelId(int $id, ReelImporter $importer): void
    {
        $this->resetErrorBag();
        if (! preg_match('~(?:\A|/channel/)(UC[\w-]{22})(?![\w-])~', trim((string) ($this->channelIds[$id] ?? '')), $match)) {
            $this->addError('channelIds.'.$id, 'Kanal kimliği UC ile başlar ve 24 karakterdir.');
            return;
        }
        $source = ReelSource::query()->where('platform', 'youtube')->findOrFail($id);
        $source->update(['external_id' => $match[1]]);
        unset($this->channelIds[$id]);
        $this->fetch($source, $importer, 'Kanal kimliği kaydedildi');
    }

    public function toggleSource(int $id): void
    {
        $source = ReelSource::query()->findOrFail($id);
        $source->update(['is_active' => ! $source->is_active]);
        Notification::make()->title($source->is_active ? 'Otomatik çekme açıldı.' : 'Otomatik çekme duraklatıldı.')->success()->send();
    }

    public function deleteSource(int $id): void
    {
        ReelSource::query()->findOrFail($id)->delete();
        Notification::make()->title('Kanal ve ondan gelen reels silindi.')->success()->send();
    }

    public function toggleReel(int $id): void
    {
        $reel = Reel::query()->findOrFail($id);
        $reel->update(['is_active' => ! $reel->is_active]);
        Notification::make()->title($reel->is_active ? 'Reels akışta görünüyor.' : 'Reels akıştan gizlendi.')->success()->send();
    }

    /** Yalnız elle eklenen silinir; kanaldan gelen silinse yeniden çekilirdi, o gizlenir. */
    public function deleteReel(int $id): void
    {
        Reel::query()->whereNull('reel_source_id')->findOrFail($id)->delete();
        Notification::make()->title('Reels silindi.')->success()->send();
    }

    public function sources()
    {
        return ReelSource::query()->withCount('reels')->orderBy('platform')->orderBy('handle')->get();
    }

    public function reels()
    {
        return Reel::query()->with('source')->latest('published_at')->latest('id')->paginate(15);
    }

    private function fetch(ReelSource $source, ReelImporter $importer, string $title): void
    {
        try {
            $count = $importer->fetchSource($source);
            Notification::make()->title($title)->body($count.' yeni reels yayınlandı.')->success()->send();
        } catch (Throwable $exception) {
            Notification::make()->title('Kanal okunamadı')->body(Str::limit($exception->getMessage(), 220))->danger()->persistent()->send();
        }
    }
}
