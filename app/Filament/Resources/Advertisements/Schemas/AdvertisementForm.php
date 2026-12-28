<?php

namespace App\Filament\Resources\Advertisements\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AdvertisementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Reklam içeriği')
                ->description('Reklamın sahibi, başlığı ve ziyaretçilerin göreceği metin.')
                ->icon('heroicon-o-megaphone')
                ->columns(2)
                ->schema([
                    Select::make('user_id')->label('Reklamveren')->relationship('user', 'username')->searchable()->preload()->required(),
                    TextInput::make('advertiser_company_name')->label('Resmi şirket adı')->required(fn (Get $get): bool => ! self::googleKodu($get('html_code')))->maxLength(255)->helperText(fn (Get $get): string => self::googleKodu($get('html_code')) ? 'Google AdSense kodu algılandı: reklamvereni Google seçer, bu alan gerekmez. Ziyaretçiye Google\'ın reklam bilgisi gösterilir.' : 'Reklamveren hakkında penceresinde herkese gösterilir.')->columnSpanFull(),
                    TextInput::make('title')->label('Başlık')->maxLength(160)->columnSpan(1),
                    Textarea::make('html_code')->label('HTML reklam kodu')->live(onBlur: true)->rows(7)->maxLength(30000)->helperText('İsteğe bağlı. HTML ve CSS desteklenir; JavaScript, formlar ve harici iframe engellenir.')->columnSpanFull(),
                    Textarea::make('description')->label('Açıklama')->rows(5)->maxLength(2000)->columnSpanFull(),
                    FileUpload::make('image_path')->label('Reklam görseli')->image()->disk('public')->directory('advertisements')->visibility('public')->imageEditor()->maxSize(5120),
                    TextInput::make('video_url')->label('Video bağlantısı')->url()->maxLength(2048),
                    TextInput::make('target_url')->label('Harici hedef bağlantı')->url()->maxLength(2048)->helperText('Boş bırakılırsa reklamın ayrıntı sayfası açılır.'),
                    TextInput::make('button_text')->label('Buton yazısı (isteğe bağlı)')->maxLength(40)->helperText('Boş bırakırsanız reklam butonu gösterilmez.'),
                ]),
            Section::make('Yayın planı')
                ->description('Reklamın yayınlanacağı tarih aralığı ve onay durumu.')
                ->icon('heroicon-o-calendar-days')
                ->columns(2)
                ->schema([
                    DateTimePicker::make('starts_at')->label('Yayın başlangıcı')->timezone('Europe/Istanbul')->required(),
                    DateTimePicker::make('ends_at')->label('Yayın bitişi')->timezone('Europe/Istanbul')->required()->after('starts_at'),
                    Select::make('status')->label('Yayın durumu')->options([
                        'pending' => 'Onay bekliyor', 'approved' => 'Onaylandı', 'rejected' => 'Reddedildi', 'paused' => 'Durduruldu',
                    ])->required()->native(false),
                    Textarea::make('rejection_reason')->label('Ret nedeni')->rows(2)->columnSpanFull(),
                ]),
            Section::make('Yayın alanı')
                ->description('Reklamın hangi alanda gösterileceğini belirle.')
                ->icon('heroicon-o-rectangle-stack')
                ->schema([
                    Toggle::make('show_in_feed')
                        ->label('Ana akışta tanıtım gönderisi olarak göster')
                        ->helperText('Etkinleştirildiğinde reklam, ana akışta tanıtım etiketiyle gönderi kartı olarak yayınlanır.')
                        ->default(true)
                        ->inline(false),
                    Toggle::make('show_above_header')
                        ->label('Header üstünde geniş reklam olarak göster')
                        ->helperText('Masaüstünde, üst menünün üzerinde kapatılabilir yatay reklam alanı. Önerilen görsel: 1200 × 250 px.')
                        ->default(false)
                        ->inline(false)
                        ->visible(fn (): bool => \Illuminate\Support\Facades\Schema::hasColumn('advertisements', 'show_above_header')),
                    Toggle::make('show_in_sidebar_widget')
                        ->label("Sağ widget'ta göster")
                        ->helperText('Etkinleştirildiğinde reklam, sitenin sağ sütunundaki reklam kutusunda yayınlanır.')
                        ->default(true)
                        ->inline(false),
                    Toggle::make('show_in_reels')
                        ->label('Reels içinde göster')
                        ->helperText('Reels izlenirken yazar adının üstünde görselli, düğmeli ve kapatılabilir kutu açılır. Reklam görseli gerekir; HTML kodu burada çalışmaz.')
                        ->default(false)
                        ->inline(false)
                        ->visible(fn (): bool => \Illuminate\Support\Facades\Schema::hasColumn('advertisements', 'show_in_reels')),
                    Toggle::make('show_above_recommendations')
                        ->label('Öneriler kutusu üstü')
                        ->helperText('Gönderi detayında yorumların altında, Benzer yazılar başlığının hemen üstünde reklam kutusu gösterilir.')
                        ->default(false)
                        ->inline(false),
                ]),
            Section::make('Ödeme ve bütçe')
                ->description('Ücretlendirme, tahsilat ve reklam harcaması.')
                ->icon('heroicon-o-banknotes')
                ->columns(2)
                ->schema([
                    Select::make('billing_type')->label('Reklam türü')->options(['free' => 'Ücretsiz', 'paid' => 'Ücretli'])->required()->native(false),
                    Select::make('payment_status')->label('Ödeme durumu')->options([
                        'pending' => 'Ödeme bekliyor', 'paid' => 'Ödeme alındı', 'failed' => 'Ödeme başarısız',
                    ])->required()->native(false),
                    TextInput::make('total_budget')->label('Toplam bütçe (₺)')->numeric()->prefix('₺')->required(),
                    TextInput::make('daily_budget')->label('Günlük bütçe (₺)')->numeric()->prefix('₺')->required(),
                    TextInput::make('spent_amount')->label('Harcanan tutar (₺)')->numeric()->prefix('₺')->required(),
                ]),
        ]);
    }

    /** Google AdSense / Ad Manager kodu mu (App\Support\AdContentSafety::isGoogle ile aynı desen). */
    private static function googleKodu(?string $html): bool
    {
        return preg_match('~adsbygoogle|googlesyndication\.com|googleadservices\.com|doubleclick\.net~i', (string) $html) === 1;
    }
}
