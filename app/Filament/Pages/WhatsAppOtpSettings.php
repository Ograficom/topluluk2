<?php

namespace App\Filament\Pages;

use App\Models\WhatsAppOtpSetting;
use App\Services\WhatsApp\NetgsmWhatsAppClient;
use App\Services\WhatsApp\WhatsAppOtp;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

/**
 * Ayarlar > WhatsApp OTP: NetGSM WhatsApp Business API bilgileri (0850 numarası) ve kodun nerede isteneceği.
 * Şifre veritabanında şifreli durur ve forma geri yüklenmez (MailSettings ile aynı yaklaşım).
 */
class WhatsAppOtpSettings extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'WhatsApp OTP';
    protected static ?string $title = 'WhatsApp OTP ayarları';
    protected static ?string $slug = 'whatsapp-otp-settings';
    protected static ?int $navigationSort = 3;
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;
    protected string $view = 'filament.pages.whatsapp-otp-settings';

    public ?array $data = [];
    public ?string $testPhone = null;
    public bool $hasStoredPassword = false;

    public function mount(): void
    {
        $settings = WhatsAppOtpSetting::current();
        $this->hasStoredPassword = filled($settings->password);

        $this->form->fill([
            'enabled' => $settings->enabled,
            'require_for_pro' => $settings->require_for_pro,
            'allow_password_reset' => $settings->allow_password_reset,
            'username' => $settings->username,
            'password' => null,
            'from_number' => $settings->from_number,
            'template' => $settings->template,
            'language' => $settings->language,
            'send_button_parameter' => $settings->send_button_parameter,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kullanım')
                    ->description('Kapalıyken şifre sıfırlama e-postayla, Pro talebi doğrulamasız çalışır.')
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->schema([
                        Toggle::make('enabled')
                            ->label('WhatsApp OTP gönderimini etkinleştir')
                            ->columnSpanFull(),
                        Toggle::make('allow_password_reset')
                            ->label('Şifremi unuttum: WhatsApp ile kod seçeneği')
                            ->helperText('Yalnız telefonunu doğrulamış kullanıcılar kullanabilir.'),
                        Toggle::make('require_for_pro')
                            ->label('Pro satın almadan önce telefon doğrulaması zorunlu'),
                    ])
                    ->columns(2),

                Section::make('NetGSM hesabı')
                    ->description('NetGSM panelinde WhatsApp Business hizmeti açık ve 0850 numaranız WhatsApp\'a bağlı olmalı.')
                    ->icon(Heroicon::OutlinedKey)
                    ->schema([
                        TextInput::make('username')
                            ->label('Abone numarası / kullanıcı kodu')
                            ->placeholder('850XXXXXXX')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('password')
                            ->label('API şifresi')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->dehydrated(fn ($state): bool => filled($state))
                            ->helperText(fn (): string => $this->hasStoredPassword
                                ? 'Kayıtlı şifre mevcut, güvenlik nedeniyle gösterilmez. Boş bırakırsanız korunur.'
                                : 'NetGSM panelinde API için tanımladığınız alt kullanıcı şifresi.')
                            ->maxLength(255),
                        TextInput::make('from_number')
                            ->label('Gönderen WhatsApp numarası')
                            ->placeholder('908501234567')
                            ->helperText('0850 numaranız, ör. 908501234567 ya da +90 850 123 45 67. Hesaba tek numara bağlıysa boş bırakılabilir.')
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (filled($value) && self::normalizeSender((string) $value) === null) {
                                    $fail('Numarayı 90 ile başlayan 12 hane olarak yazın (ör. 908501234567).');
                                }
                            })
                            ->maxLength(20),
                    ])
                    ->columns(2),

                Section::make('Mesaj şablonu')
                    ->description('Meta onaylı "authentication" kategorisinde bir şablon kullanılmalı. Şablon gövdesindeki {{1}} koda dönüşür.')
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->schema([
                        TextInput::make('template')
                            ->label('Şablon adı')
                            ->placeholder('netgsm_verify_code')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('language')
                            ->label('Şablon dili')
                            ->placeholder('tr')
                            ->required()
                            ->maxLength(10),
                        Toggle::make('send_button_parameter')
                            ->label('"Kodu kopyala" düğmesine de kodu gönder')
                            ->helperText('Şablonda kopyalama/URL düğmesi varsa açık kalmalı; yoksa NetGSM parametre hatası döner.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $password = data_get($this->data, 'password');
        $settings = WhatsAppOtpSetting::current();

        if (! filled($password) && ! filled($settings->password) && ($data['enabled'] ?? false)) {
            Notification::make()->title('API şifresi gerekli')->body('Gönderimi açmak için NetGSM API şifresini girin.')->danger()->send();

            return;
        }

        $settings->fill([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'require_for_pro' => (bool) ($data['require_for_pro'] ?? false),
            'allow_password_reset' => (bool) ($data['allow_password_reset'] ?? false),
            'username' => trim((string) $data['username']),
            'from_number' => filled($data['from_number'] ?? null) ? self::normalizeSender((string) $data['from_number']) : null,
            'template' => trim((string) $data['template']),
            'language' => trim((string) $data['language']),
            'send_button_parameter' => (bool) ($data['send_button_parameter'] ?? false),
        ]);

        if (filled($password)) {
            $settings->password = $password;
        }

        $settings->save();
        $this->hasStoredPassword = filled($settings->fresh()->password);
        $this->data['password'] = null;

        Notification::make()->title('WhatsApp OTP ayarları kaydedildi')->success()->send();
    }

    /** +90 850 123 45 67, 0850 123 45 67 ya da 908501234567 → 908501234567; geçersizse null. */
    public static function normalizeSender(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '9'.$digits;
        } elseif (strlen($digits) === 10) {
            $digits = '90'.$digits;
        }

        return preg_match('/^90\d{10}$/', $digits) ? $digits : null;
    }

    public function sendTest(): void
    {
        $phone = WhatsAppOtp::normalizePhone($this->testPhone);

        if ($phone === null) {
            Notification::make()->title('Geçerli bir cep telefonu numarası girin.')->warning()->send();

            return;
        }

        $settings = WhatsAppOtpSetting::current();
        if (! $settings->isConfigured()) {
            Notification::make()->title('Ayarlar eksik')->body('Önce kullanıcı kodu, API şifresi ve şablon adını kaydedin.')->danger()->send();

            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            (new NetgsmWhatsAppClient($settings))->sendOtp($phone, $code);

            Notification::make()
                ->title('Test kodu gönderildi')
                ->body('WhatsApp\'a '.$code.' kodu gelmeli. Gelmezse şablon adını ve 0850 numarasının WhatsApp bağlantısını kontrol edin.')
                ->success()
                ->persistent()
                ->send();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Test kodu gönderilemedi')
                ->body($exception->getMessage().' Ayrıntı uygulama günlüklerinde.')
                ->danger()
                ->persistent()
                ->send();
        }
    }
}
