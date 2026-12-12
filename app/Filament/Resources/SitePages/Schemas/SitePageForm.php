<?php

namespace App\Filament\Resources\SitePages\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SitePageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Sayfa başlığı')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Set $set) => $set('slug', Str::slug($state ?? ''))),
            TextInput::make('slug')
                ->label('URL / Slug')
                ->required()
                ->maxLength(180)
                ->unique(ignoreRecord: true)
                ->helperText('Örnek: about → /page/about'),
            RichEditor::make('content')
                ->label('Sayfa içeriği')
                ->columnSpanFull()
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsDirectory('site-pages')
                ->toolbarButtons([
                    'bold', 'italic', 'underline', 'strike',
                    'h2', 'h3', 'bulletList', 'orderedList',
                    'blockquote', 'link', 'attachFiles',
                    'undo', 'redo',
                ]),
            TextInput::make('meta_title')
                ->label('SEO başlığı')
                ->maxLength(255)
                ->live(debounce: 400)
                ->hint(fn (?string $state): string => mb_strlen((string) $state).' / 60 karakter')
                ->helperText('Boş bırakılırsa sayfa başlığı kullanılır. Önerilen: 50–60 karakter.'),
            Textarea::make('meta_description')
                ->label('SEO açıklaması')
                ->rows(3)
                ->maxLength(500)
                ->live(debounce: 400)
                ->hint(fn (?string $state): string => mb_strlen((string) $state).' / 160 karakter')
                ->helperText('Boş bırakılırsa sayfa içeriğinin ilk cümleleri kullanılır. Önerilen: 140–160 karakter.')
                ->columnSpanFull(),
            TextInput::make('meta_keywords')
                ->label('SEO anahtar kelimeleri')
                ->maxLength(2000)
                ->helperText('Virgülle ayırın. Google bu alanı doğrudan sıralama faktörü olarak kullanmaz.')
                ->columnSpanFull(),
            TextInput::make('canonical_url')
                ->label('Canonical URL')
                ->url()
                ->maxLength(2048)
                ->helperText('Boş bırakılırsa sayfanın kendi adresi kullanılır.')
                ->columnSpanFull(),
            TextInput::make('og_image')
                ->label('Sosyal paylaşım görseli URL')
                ->url()
                ->maxLength(2048)
                ->helperText('Boş bırakılırsa site genelindeki varsayılan görsel kullanılır.')
                ->columnSpanFull(),
            Toggle::make('robots_index')
                ->label('Arama motorlarında indekslensin')
                ->default(true)
                ->helperText('Kapalıysa sayfa noindex,follow olarak işaretlenir.'),
            Toggle::make('is_published')
                ->label('Yayında')
                ->default(true),
            Toggle::make('show_in_footer')
                ->label('Alt bilgide göster')
                ->helperText('Kapalıysa sayfa yayında kalır ve doğrudan bağlantısıyla açılır; yalnızca alt bilgi menüsünde gösterilmez.')
                ->default(true),
            TextInput::make('footer_sort_order')
                ->label('Alt bilgi sırası')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->helperText('Küçük sayı önce gösterilir. Aynı sıradaki sayfalar başlığa göre sıralanır.'),
            DateTimePicker::make('published_at')
                ->label('Yayın tarihi')
                ->timezone('Europe/Istanbul')
                ->default(now())
                ->seconds(false)
                ->helperText('Boş bırakılırsa sayfa hemen yayınlanır. İleri bir tarih seçerseniz o tarihte yayınlanır.'),
        ]);
    }
}
