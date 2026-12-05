<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class PageSpeedReport extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Web performansı';
    protected static ?string $title = 'Web performansı';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected string $view = 'filament.pages.page-speed-report';

    public function getViewData(): array
    {
        $history = [];
        try {
            $disk = Storage::disk('local');
            if ($disk->exists('seo/pagespeed-history.json')) {
                $history = json_decode($disk->get('seo/pagespeed-history.json'), true);
            }
        } catch (\Throwable $e) {
            $history = [];
        }
        $history = collect(is_array($history) ? $history : [])->filter(fn ($row) => is_array($row))->reverse()->values();
        return [
            'configured' => filled(config('services.pagespeed.key')),
            'latest' => $history->unique('strategy')->keyBy('strategy'),
            'history' => $history->take(30),
        ];
    }
}
