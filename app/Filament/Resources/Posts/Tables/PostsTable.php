<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Channel;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostsTable
{

    /** Editorial indicators, not a plagiarism or AdSense compliance verdict. */
    private static function quality($record): array
    {
        $body = (string) $record->body;
        $decoded = json_decode($body, true);
        if (is_array($decoded) && is_array($decoded['blocks'] ?? null)) {
            $parts = [];
            foreach ($decoded['blocks'] as $block) {
                foreach (['text', 'caption'] as $key) {
                    $value = data_get($block, 'data.'.$key);
                    if (is_string($value)) $parts[] = $value;
                }
                foreach ((array) data_get($block, 'data.items', []) as $item) {
                    $value = is_string($item) ? $item : data_get($item, 'content');
                    if (is_string($value)) $parts[] = $value;
                }
            }
            $body = implode(' ', $parts);
        }
        $plain = trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $words = preg_match_all('/[\p{L}\p{N}]+/u', $plain) ?: 0;
        $issues = [];
        if ($words < 150) $issues[] = 'Kısa metin (150 kelimenin altında)';
        if (mb_strlen(trim((string) $record->title)) < 15) $issues[] = 'Kısa başlık';
        if (mb_strlen(trim((string) $record->excerpt)) < 50) $issues[] = 'Kısa özet';
        if (blank($record->content_source)) $issues[] = 'Kaynak alanı boş (gerekiyorsa ekleyin)';
        if (! $record->channel_id) $issues[] = 'Kanal seçilmemiş';
        if (empty($record->tags)) $issues[] = 'Etiket alanı boş';
        if (preg_match('/(?:NASA Science|Wikipedia|Britannica)\s*\+\d+/iu', $plain)) $issues[] = 'Düzenlenmemiş kaynak ifadesi';
        return ['words' => $words, 'issues' => $issues, 'score' => max(0, 100 - count($issues) * 15)];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable()
                    ->limit(48),
                TextColumn::make('editorial_quality')
                    ->label('İçerik kalite kontrolü')
                    ->state(fn ($record): string => self::quality($record)['score'].'/100')
                    ->badge()
                    ->color(fn ($record): string => match (true) {
                        self::quality($record)['score'] >= 85 => 'success',
                        self::quality($record)['score'] >= 55 => 'warning',
                        default => 'danger',
                    })
                    ->description(fn ($record): string => self::quality($record)['words'].' kelime')
                    ->tooltip(fn ($record): string => implode(' • ', self::quality($record)['issues']) ?: 'Temel kontroller tamam'),
                TextColumn::make('is_spam')
                    ->label('Koruma')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Spam incelemesinde' : 'Temiz')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                TextColumn::make('channel.name')
                    ->label('Kanal')
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Yayında')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('Yayın tarihi')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('views')
                    ->label('Görüntülenme')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('editorial_check')
                    ->label('Kalite kontrolü')
                    ->options(['source' => 'Kaynak alanı boş', 'channel' => 'Kanal eksik', 'excerpt' => 'Özet kısa', 'imported' => 'RSS ile aktarılan'])
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        return match ($data['value'] ?? null) {
                            'source' => $query->where(fn ($q) => $q->whereNull('content_source')->orWhere('content_source', '')),
                            'channel' => $query->whereNull('channel_id'),
                            'excerpt' => $query->whereRaw('LENGTH(COALESCE(excerpt, ?)) < ?', ['', 50]),
                            'imported' => $query->whereExists(fn ($q) => $q->selectRaw('1')->from('rss_items')->whereColumn('rss_items.published_post_id', 'posts.id')),
                            default => $query,
                        };
                    }),
                SelectFilter::make('is_spam')
                    ->label('Spam durumu')
                    ->options([1 => 'Spam incelemesinde', 0 => 'Temiz postlar']),
                SelectFilter::make('channel_id')
                    ->label('Kanal')
                    ->options(fn () => Channel::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('is_published')
                    ->label('Durum')
                    ->options([1 => 'Yayında', 0 => 'Taslak']),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('editorialQuality')
                    ->label('Kalite incelemesi')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->modalHeading('İçerik kalite incelemesi')
                    ->modalDescription(fn ($record): string => 'Editoryal kontrol: '.self::quality($record)['score'].'/100 — '.self::quality($record)['words'].' kelime. '.(implode(' • ', self::quality($record)['issues']) ?: 'Temel eksiklik bulunmadı.').' Bu sonuç özgünlük veya AdSense onayı garantisi değildir.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Kapat'),
                Action::make('approveSpam')
                    ->label('Spam değil, yayınla')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => (bool) $record->is_spam)
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update(['is_spam' => false, 'is_published' => true, 'published_at' => $record->published_at ?? now()])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
