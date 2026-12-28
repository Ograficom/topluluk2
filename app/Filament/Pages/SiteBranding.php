<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SiteBranding extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Marka ayarları';

    protected static ?string $title = 'Site markası';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.site-branding';

    public ?array $data = [];

    public ?string $currentLogoUrl = null;

    public ?string $currentFaviconUrl = null;

    public function mount(): void
    {
        $settings = SiteSetting::current();
        $this->currentLogoUrl = $settings?->brandLogoUrl();
        $this->currentFaviconUrl = $settings?->faviconUrl();

        $this->form->fill([
            'brand_name' => $settings?->brand_name ?? SiteSetting::DEFAULT_BRAND_NAME,
            'footer_year' => $settings?->footer_year ?? now()->year,
            'admin_header_color' => $settings?->headerColor('admin'),
            'site_header_color' => $settings?->headerColor('site'),
            'instagram_url' => $settings?->instagram_url,
            'telegram_url' => $settings?->telegram_url,
            'threads_url' => $settings?->threads_url,
            'social_networks' => array_values(array_filter([
                ($settings?->google_login_enabled ?? false) ? 'google' : null,
                ($settings?->yandex_login_enabled ?? false) ? 'yandex' : null,
            ])),
            'google_client_id' => $settings?->google_client_id,
            'google_client_secret' => null,
            'yandex_client_id' => $settings?->yandex_client_id,
            'yandex_client_secret' => null,
            'facebook_login_enabled' => (bool) ($settings?->facebook_login_enabled ?? false),
            'facebook_client_id' => $settings?->facebook_client_id,
            'facebook_client_secret' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('social_networks')->default([]),
                Section::make('Marka kimliği')
                    ->description('Sitenin adı ve alt bilgisinde görünecek yıl.')
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('Marka adı')
                            ->required()
                            ->maxLength(80)
                            ->columnSpanFull(),
                        TextInput::make('footer_year')
                            ->label('Telif yılı')
                            ->numeric()
                            ->integer()
                            ->minValue(1900)
                            ->maxValue(9999)
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Üst çubuk rengi')
                    ->description('Açık temada kullanılır; koyu temada üst çubuk koyu kalır. Boş bırakırsanız varsayılan renge döner.')
                    ->schema([
                        ColorPicker::make('admin_header_color')
                            ->label('Yönetim paneli')
                            ->placeholder('#D9F0FF')
                            ->regex('/^#[0-9A-Fa-f]{6}$/')
                            ->validationMessages(['regex' => 'Rengi #D9F0FF biçiminde yazın.'])
                            ->helperText('Koyu bir renkte yazılar kendiliğinden beyaz olur.')
                            ->nullable(),
                        ColorPicker::make('site_header_color')
                            ->label('Site')
                            ->placeholder('#F7F7F7')
                            ->regex('/^#[0-9A-Fa-f]{6}$/')
                            ->validationMessages(['regex' => 'Rengi #F7F7F7 biçiminde yazın.'])
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (preg_match('/^#[0-9a-f]{6}$/i', (string) $value) && SiteSetting::isDarkColor($value)) $fail('Daha açık bir renk seçin; sitedeki yazı ve simgeler siyah olduğu için okunmaz.');
                            })
                            ->helperText('Ziyaretçilerin gördüğü üst çubuk. Açık bir renk seçin.')
                            ->nullable(),
                    ])
                    ->columns(2),
                Section::make('Google OAuth ayarları')
                    ->description('Geri dönüş URL: '.route('oauth.callback', ['provider' => 'google']))
                    ->schema([
                        TextInput::make('google_client_id')->label('OAuth Client ID')->maxLength(255)->nullable(),
                        TextInput::make('google_client_secret')->label('OAuth Client Secret')->password()->revealable()->nullable()->helperText('Kayıtlı anahtar güvenlik için gösterilmez. Değiştirmeyecekseniz boş bırakın.'),
                    ])->columns(2),
                Section::make('Yandex OAuth ayarları')
                    ->description('Geri dönüş URL: '.route('oauth.callback', ['provider' => 'yandex']))
                    ->schema([
                        TextInput::make('yandex_client_id')->label('OAuth Client ID')->maxLength(255)->nullable(),
                        TextInput::make('yandex_client_secret')->label('OAuth Client Secret')->password()->revealable()->nullable()->helperText('Kayıtlı anahtar güvenlik için gösterilmez. Değiştirmeyecekseniz boş bırakın.'),
                    ])->columns(2),
                Section::make('Facebook ile giriş')
                    ->description('developers.facebook.com > Uygulamam > Facebook Girişi > Ayarlar > Geçerli OAuth Yönlendirme URI\'leri: '.route('oauth.callback', ['provider' => 'facebook']))
                    ->schema([
                        Toggle::make('facebook_login_enabled')->label('Facebook ile girişi aç')->columnSpanFull(),
                        TextInput::make('facebook_client_id')->label('Uygulama Kimliği (App ID)')->maxLength(255)->nullable(),
                        TextInput::make('facebook_client_secret')->label('Uygulama Sırrı (App Secret)')->password()->revealable()->nullable()->helperText('Kayıtlı anahtar güvenlik için gösterilmez. Değiştirmeyecekseniz boş bırakın.'),
                    ])->columns(2),
                Section::make('Sosyal bağlantılar')
                    ->description('Boş bıraktığınız bağlantılar sitede gösterilmez.')
                    ->schema([
                        TextInput::make('instagram_url')
                            ->label('Instagram')
                            ->url()
                            ->maxLength(2048)
                            ->nullable(),
                        TextInput::make('telegram_url')
                            ->label('Telegram')
                            ->url()
                            ->maxLength(2048)
                            ->nullable(),
                        TextInput::make('threads_url')
                            ->label('Threads')
                            ->url()
                            ->maxLength(2048)
                            ->nullable(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }


    public function save(): void
    {
        $data = $this->form->getState();
        $settings = SiteSetting::current() ?? new SiteSetting;

        $settings->id = 1;
        $settings->brand_name = $data['brand_name'];
        $settings->footer_year = $data['footer_year'];
        $oldHeader = $settings->headerColor('admin');
        if (\Illuminate\Support\Facades\Schema::hasColumn('site_settings', 'admin_header_color')) {
            $settings->admin_header_color = $data['admin_header_color'] ?? null ?: null;
            $settings->site_header_color = $data['site_header_color'] ?? null ?: null;
        } elseif (filled($data['admin_header_color'] ?? null) || filled($data['site_header_color'] ?? null)) {
            Notification::make()->title('Üst çubuk rengi için önce sunucuda "php artisan migrate" komutunu çalıştırın.')->danger()->send();
            return;
        }
        $settings->instagram_url = filled($data['instagram_url'] ?? null) ? $data['instagram_url'] : null;
        $settings->telegram_url = filled($data['telegram_url'] ?? null) ? $data['telegram_url'] : null;
        $settings->threads_url = filled($data['threads_url'] ?? null) ? $data['threads_url'] : null;
        $socialNetworks = $data['social_networks'] ?? [];
        $settings->google_login_enabled = in_array('google', $socialNetworks, true);
        $settings->google_client_id = filled($data['google_client_id'] ?? null) ? $data['google_client_id'] : null;
        if (filled($data['google_client_secret'] ?? null)) $settings->google_client_secret = $data['google_client_secret'];
        $settings->yandex_login_enabled = in_array('yandex', $socialNetworks, true);
        $settings->yandex_client_id = filled($data['yandex_client_id'] ?? null) ? $data['yandex_client_id'] : null;
        if (filled($data['yandex_client_secret'] ?? null)) $settings->yandex_client_secret = $data['yandex_client_secret'];
        $settings->facebook_login_enabled = (bool) ($data['facebook_login_enabled'] ?? false);
        $settings->facebook_client_id = filled($data['facebook_client_id'] ?? null) ? trim($data['facebook_client_id']) : null;
        if (filled($data['facebook_client_secret'] ?? null)) $settings->facebook_client_secret = trim($data['facebook_client_secret']);
        if ($settings->facebook_login_enabled && (! filled($settings->facebook_client_id) || ! filled($settings->facebook_client_secret))) { Notification::make()->title('Facebook girişi için App ID ve App Secret gerekli.')->danger()->send(); return; }
        if ($settings->google_login_enabled && (! filled($settings->google_client_id) || ! filled($settings->google_client_secret))) { Notification::make()->title('Google girişi için Client ID ve Secret gerekli.')->danger()->send(); return; }
        if ($settings->yandex_login_enabled && (! filled($settings->yandex_client_id) || ! filled($settings->yandex_client_secret))) { Notification::make()->title('Yandex girişi için Client ID ve Secret gerekli.')->danger()->send(); return; }
        $settings->save();

        $this->currentLogoUrl = $settings->brandLogoUrl();
        $this->currentFaviconUrl = $settings->faviconUrl();

        Notification::make()
            ->title('Marka ayarları kaydedildi.')
            ->success()
            ->send();

        // Üst çubuk sayfanın başında çizilir; yeni renk sayfa yenilenince görünür.
        if ($settings->headerColor('admin') !== $oldHeader) $this->redirect(static::getUrl());
    }
}
