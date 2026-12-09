<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Tag;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\View;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Başlık')->required()->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Set $set) => $set('slug', Str::slug($state ?? ''))),
            TextInput::make('slug')->label('URL adresi')->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('channel_id')->label('Kanal')
                ->options(fn () => Channel::query()->orderBy('name')->pluck('name', 'id'))
                ->searchable()->preload(),
            Textarea::make('excerpt')->label('Kısa açıklama')->required()->maxLength(500)->rows(3)->columnSpanFull(),
            Textarea::make('meta_description')->label('SEO meta açıklaması')->maxLength(500)->rows(3)
                ->helperText('Arama motoru sonuçlarında yazı başlığının altında görünebilecek açıklama. Boş bırakılırsa kısa açıklama kullanılır.')
                ->columnSpanFull(),
            Textarea::make('content_source')->label('Kaynakça')->maxLength(1000)->rows(4)
                ->helperText('Her satıra bir kaynak: bağlantı, kaynak adı veya Kaynak adı | bağlantı.')->columnSpanFull(),
            Textarea::make('body')->label('Yazı')->required()->rows(14)->columnSpanFull(),
            TextInput::make('cover_image')->label('Kapak görseli adresi')->maxLength(2048)
                ->placeholder('https://... veya assets/img/...')->columnSpanFull(),
            Select::make('tagRecords')->label('Etiketler')->relationship('tagRecords', 'name')
                ->multiple()->searchable()->preload()->columnSpanFull()
                ->createOptionForm([
                    TextInput::make('name')->label('Etiket adı')->required()->maxLength(100),
                ])
                ->createOptionUsing(fn (array $data): int => Tag::create([
                    'name' => trim($data['name']),
                    'slug' => Str::slug($data['name']),
                ])->getKey()),
            DateTimePicker::make('published_at')->label('Yayın tarihi'),
            Toggle::make('is_published')->label('Yayında')->default(false),
            Toggle::make('ads_blocked')->label('Reklam gösterimini engelle')
                ->helperText('AdSense veya reklam politikalarına uygun olmayan içeriklerde tüm sayfa reklamlarını kapatır.')
                ->default(false),
            Toggle::make('is_adult')->label('18+ içerik')
                ->helperText('Yetişkinlere yönelik içerikler, yaş filtresi kapalı kullanıcılara gizlenir.')
                ->default(false),
            View::make('filament.posts.social-share')
                ->visible(fn (?Post $record): bool => $record !== null && $record->exists)
                ->columnSpanFull(),
        ]);
    }
}
