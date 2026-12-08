<?php

namespace App\Filament\Pages;

use App\Services\PostViewTestSimulator;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PostViewTests extends Page
{
    protected static ?string $slug = 'post-view-tests';
    protected static ?string $title = 'Test görüntülemeleri';
    protected static ?string $navigationLabel = 'Test görüntülemeleri';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-eye';
    protected static bool $shouldRegisterNavigation = false;
    protected string $view = 'filament.pages.post-view-tests';
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $row = DB::table('post_view_test_settings')->where('id', 1)->first();
        $this->form->fill([
            'enabled' => (bool) $row->enabled,
            'target' => $row->target,
            'post_ids' => json_decode($row->post_ids ?? '[]', true) ?: [],
            'minimum' => $row->minimum,
            'maximum' => $row->maximum,
            'interval_minutes' => $row->interval_minutes,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Simülasyon ayarları')->schema([
                Toggle::make('enabled')->label('Otomatik test görüntülemesi')->default(false),
                Select::make('target')->label('Gönderiler')->options(['all' => 'Tüm uygun gönderiler', 'selected' => 'Seçilen gönderiler'])->required()->live(),
                Select::make('post_ids')->label('Gönderi seç')->multiple()->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => app(PostViewTestSimulator::class)->eligible()->where('title', 'like', '%'.$search.'%')->limit(50)->pluck('title', 'id')->all())
                    ->getOptionLabelsUsing(fn (array $values): array => app(PostViewTestSimulator::class)->eligible()->whereIn('id', $values)->pluck('title', 'id')->all())
                    ->visible(fn ($get): bool => $get('target') === 'selected')
                    ->helperText('Başlık ile ara. En fazla 100 gönderi.'),
                TextInput::make('minimum')->label('En az test görüntülemesi')->integer()->minValue(1)->maxValue(1000)->required(),
                TextInput::make('maximum')->label('En çok test görüntülemesi')->integer()->minValue(1)->maxValue(1000)->required(),
                TextInput::make('interval_minutes')->label('Çalışma aralığı (dakika)')->integer()->minValue(5)->maxValue(1440)->required(),
            ])->columns(2),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $state = $this->form->getState();
        $data = Validator::make($state, [
            'enabled' => ['required', 'boolean'],
            'target' => ['required', Rule::in(['all', 'selected'])],
            'post_ids' => ['required_if:target,selected', 'nullable', 'array', 'max:100'],
            'post_ids.*' => ['integer', 'distinct', 'exists:posts,id'],
            'minimum' => ['required', 'integer', 'min:1', 'max:1000'],
            'maximum' => ['required', 'integer', 'gte:minimum', 'max:1000'],
            'interval_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ])->validate();
        $ids = $data['target'] === 'selected' ? array_map('intval', $data['post_ids'] ?? []) : [];
        sort($ids);
        DB::transaction(function () use ($data, $ids): void {
            $settings = DB::table('post_view_test_settings')->where('id', 1)->lockForUpdate()->first();
            $previousIds = array_map('intval', json_decode($settings->post_ids ?? '[]', true) ?: []);
            sort($previousIds);
            DB::table('post_view_test_settings')->where('id', 1)->update([
                'enabled' => $data['enabled'], 'target' => $data['target'],
                'post_ids' => json_encode($ids),
                'minimum' => $data['minimum'], 'maximum' => $data['maximum'],
                'interval_minutes' => $data['interval_minutes'],
                'cursor' => $settings->target !== $data['target'] || $previousIds !== $ids ? 0 : $settings->cursor,
                'next_run_at' => now()->addMinutes((int) $data['interval_minutes']),
            ]);
        });
        Notification::make()->title('Test ayarları kaydedildi')->success()->send();
    }

    public function runOnce(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->save();
        $count = app(PostViewTestSimulator::class)->run(true);
        Notification::make()->title($count.' gönderi için test verisi oluşturuldu')->success()->send();
    }
}
