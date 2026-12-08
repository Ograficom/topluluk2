<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class PageSpeedReport extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Web performansı';
    protected static ?string $title = 'Web performansı';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected string $view = 'filament.pages.page-speed-report';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('measure')
                ->label('Şimdi test et')
                ->icon(Heroicon::OutlinedPlay)
                ->disabled(fn (): bool => !filled(config('services.pagespeed.key')) || Cache::has('seo.pagespeed.requested') || $this->measurementRunning())
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);
                    if (!filled(config('services.pagespeed.key')) || $this->measurementRunning()) {
                        return;
                    }
                    if (Cache::add('seo.pagespeed.requested', now()->toIso8601String(), now()->addMinutes(15))) {
                        Notification::make()->title('Ölçüm istendi')->body('Zamanlayıcı bir sonraki dakikada testi başlatır.')->success()->send();
                    }
                }),
        ];
    }

    private function measurementRunning(): bool
    {
        $status = Cache::get('seo.pagespeed.status', []);
        return ($status['state'] ?? null) === 'running'
            && isset($status['at'])
            && \Illuminate\Support\Carbon::parse($status['at'])->gt(now()->subMinutes(10));
    }

    public function getViewData(): array
    {
        $history = [];
        $historyError = false;
        try {
            $disk = Storage::disk('local');
            if ($disk->exists('seo/pagespeed-history.json')) {
                $history = json_decode($disk->get('seo/pagespeed-history.json'), true, 512, JSON_THROW_ON_ERROR);
                $historyError = !is_array($history);
            }
        } catch (\Throwable $e) {
            $historyError = true;
            $history = [];
        }
        $history = collect(is_array($history) ? $history : [])->filter(fn ($row) => is_array($row))->reverse()->values();
        return [
            'configured' => filled(config('services.pagespeed.key')),
            'status' => Cache::get('seo.pagespeed.status', []),
            'requested' => Cache::get('seo.pagespeed.requested'),
            'running' => $this->measurementRunning(),
            'historyError' => $historyError,
            'latest' => $history->unique('strategy')->keyBy('strategy'),
            'history' => $history->take(30),
        ];
    }
}
