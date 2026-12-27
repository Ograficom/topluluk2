<x-filament-panels::page>
    <style>

        .ad-manager-welcome{display:flex;align-items:center;gap:16px;padding:22px 24px;border:0;border-radius:20px;background:var(--og-card)}
        .ad-manager-icon{display:grid;place-items:center;flex:0 0 48px;width:48px;height:48px;border-radius:13px;background:var(--og-soft);color:var(--og-accent)}
        .ad-manager-icon svg{width:24px;height:24px}
        .ad-manager-eyebrow{margin:0 0 4px;color:var(--og-accent);font-size:12px;font-weight:500;letter-spacing:.09em}
        .ad-manager-welcome h2{margin:0;color:var(--og-ink);font-size:18px;font-weight:500}
        .ad-manager-welcome p:last-child{margin:5px 0 0;color:var(--og-muted);font-size:13px;line-height:1.6}
        .ad-stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:18px}
        .ad-stat-card,.ad-analytics-panel{min-width:0;border:0;border-radius:20px;background:var(--og-card)}
        .ad-stat-card{position:relative;padding:18px}
        .ad-stat-icon{display:grid;place-items:center;width:38px;height:38px;margin-bottom:13px;border-radius:11px}
        .ad-stat-icon svg{width:19px;height:19px}
        .ad-stat-icon.blue{background:var(--og-soft);color:var(--og-accent)}.ad-stat-icon.violet{background:#f3e8ff;color:#9333ea}.ad-stat-icon.green{background:#dcfce7;color:#16a34a}.ad-stat-icon.amber{background:#fef3c7;color:#d97706}.ad-stat-icon.cyan{background:#cffafe;color:#0891b2}.ad-stat-icon.rose{background:#ffe4e6;color:#e11d48}
        .ad-stat-card p{margin:0 0 5px;color:var(--og-muted);font-size:13px;font-weight:500}
        .ad-stat-card strong{display:block;color:var(--og-ink);font-size:27px;font-weight:500;line-height:1.25;letter-spacing:-.03em}
        .ad-stat-card small{display:block;margin-top:7px;color:var(--og-muted);font-size:12px}
        .ad-analytics-panel{margin-top:18px;padding:20px}
        .ad-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:15px;border-bottom:1px solid var(--og-line)}
        .ad-panel-heading h3{margin:0;color:var(--og-ink);font-size:16px;font-weight:500}
        .ad-panel-heading p{margin:4px 0 0;color:var(--og-muted);font-size:13px}
        .ad-period-label,.ad-count-label{padding:6px 10px;border-radius:8px;background:var(--og-chip);color:var(--og-muted);font-size:12px;font-weight:500;white-space:nowrap}
        .ad-chart-legend{display:flex;gap:18px;margin:16px 0 8px;color:#64748b;font-size:12px}
        .ad-chart-legend span{display:flex;align-items:center;gap:7px}.ad-chart-legend i{width:8px;height:8px;border-radius:3px}.impression-dot{background:var(--og-accent)}.click-dot{background:#16a34a}
        .ad-bar-chart{display:grid;grid-template-columns:repeat(14,minmax(0,1fr));gap:8px;min-height:180px;padding:12px 2px 0}
        .ad-chart-day{display:flex;min-width:0;flex-direction:column;align-items:center;justify-content:flex-end;gap:9px}
        .ad-bars{display:flex;align-items:flex-end;justify-content:center;gap:3px;width:100%;height:145px;border-bottom:1px solid #e2e8f0;background:repeating-linear-gradient(to top,transparent 0,transparent 35px,#f1f5f9 36px)}
        .ad-bar{display:block;width:min(13px,38%);min-height:2px;border-radius:4px 4px 0 0}.impression-bar{background:#3b82f6}.click-bar{background:#16a34a}
        .ad-chart-day small{color:#94a3b8;font-size:12px;white-space:nowrap}
        .ad-chart-empty{margin:12px 0 0;color:#94a3b8;font-size:13px;text-align:center}
        .ad-list-panel{padding-bottom:5px}.ad-table-wrap{overflow-x:auto}
        .ad-performance-table{width:100%;border-collapse:collapse;white-space:nowrap}
        .ad-performance-table th{padding:12px 13px;background:var(--og-chip);color:var(--og-muted);font-size:12px;font-weight:500;text-align:left}
        .ad-performance-table td{padding:13px;border-top:1px solid var(--og-line);color:var(--og-ink);font-size:13px}
        .ad-name-cell{display:flex;align-items:center;gap:10px;min-width:190px}.ad-name-cell img,.ad-thumb-placeholder{display:grid;width:38px;height:38px;flex:0 0 38px;place-items:center;object-fit:cover;border-radius:8px;background:var(--og-chip);color:var(--og-muted)}
        .ad-name-cell strong,.ad-name-cell small{display:block;max-width:220px;overflow:hidden;text-overflow:ellipsis}.ad-name-cell strong{color:var(--og-ink);font-size:13px}.ad-name-cell small,.ad-date-range{margin-top:3px;color:var(--og-muted);font-size:12px}
        .ad-number{font-variant-numeric:tabular-nums;font-weight:500}
        .ad-ctr-pill{padding:5px 8px;border-radius:7px;background:var(--og-soft);color:var(--og-accent);font-size:12px;font-weight:500}
        .ad-live-status{display:inline-block;padding:4px 7px;border-radius:6px;font-size:12px;font-weight:500}.ad-live-status.is-live{background:#dcfce7;color:#15803d}.ad-live-status.is-ended{background:var(--og-chip);color:var(--og-muted)}.ad-date-range{display:block}
        .ad-empty-state{display:flex;align-items:center;flex-direction:column;gap:8px;padding:38px 15px;color:var(--og-muted);text-align:center}.ad-empty-state svg{width:30px;height:30px}.ad-empty-state strong{color:var(--og-muted);font-size:14px}.ad-empty-state span{font-size:13px}
        .dark .ad-manager-welcome,.dark .ad-stat-card,.dark .ad-analytics-panel{border-color:var(--og-line);background:var(--og-card)}
        .dark .ad-manager-welcome h2,.dark .ad-panel-heading h3,.dark .ad-stat-card strong,.dark .ad-name-cell strong{color:var(--og-ink)}
        .dark .ad-manager-welcome p:last-child,.dark .ad-panel-heading p,.dark .ad-stat-card p,.dark .ad-stat-card small,.dark .ad-chart-legend,.dark .ad-performance-table td{color:#a1a1aa}
        .dark .ad-period-label,.dark .ad-count-label,.dark .ad-performance-table th{background:var(--og-chip);color:var(--og-muted)}
        .dark .ad-panel-heading{border-color:var(--og-line)}.dark .ad-performance-table td{border-color:var(--og-line)}.dark .ad-bars{border-color:#3f3f46;background:repeating-linear-gradient(to top,transparent 0,transparent 35px,#303039 36px)}
        .dark .ad-empty-state strong{color:var(--og-ink)}
        @media(max-width:1024px){.ad-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:640px){.ad-manager-welcome{align-items:flex-start;padding:17px}.ad-manager-icon{flex-basis:42px;width:42px;height:42px}.ad-stat-grid{gap:9px}.ad-stat-card{padding:13px}.ad-stat-card strong{font-size:22px}.ad-stat-card small{font-size:12px}.ad-analytics-panel{padding:14px}.ad-bar-chart{gap:3px;min-height:150px}.ad-bars{height:115px}.ad-chart-day small{font-size:12px;transform:rotate(-35deg);transform-origin:top center}.ad-panel-heading h3{font-size:14px}}
    
        .ad-manager-welcome { min-height:118px; padding:22px 24px; border:0; border-radius:20px; background:var(--og-card); }
        .ad-manager-icon { border:1px solid var(--og-line); }
        .dark .ad-manager-welcome { border-color:var(--og-line); background:var(--og-card); }
        .dark .ad-manager-icon { border-color:var(--og-line); }
        @media(max-width:640px) { .ad-manager-welcome { min-height:0; padding:16px; border-radius:13px; } }
    </style>

    @if (auth()->user()?->is_admin)
        <x-filament::section>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">Reklam oluşturma sayfası yayın durumu</span>
                        <x-filament::badge :color="$advertisementCreationEnabled ? 'success' : 'gray'">
                            {{ $advertisementCreationEnabled ? 'Açık' : 'Kapalı' }}
                        </x-filament::badge>
                    </div>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kapalıyken Reklam ver bağlantıları gizlenir ve yeni reklam başvuruları alınmaz. Mevcut reklamlar ve istatistikler korunur.</p>
                </div>
                <x-filament::button type="button" wire:click="toggleAdvertisementCreation" wire:loading.attr="disabled" wire:target="toggleAdvertisementCreation" :color="$advertisementCreationEnabled ? 'danger' : 'success'">
                    {{ $advertisementCreationEnabled ? 'Reklam oluşturmayı kapat' : 'Reklam oluşturmayı aç' }}
                </x-filament::button>
            </div>
        </x-filament::section>
    @endif

    <div class="ad-stat-grid">
        <article class="ad-stat-card">
            <span class="ad-stat-icon blue"><x-filament::icon icon="heroicon-o-megaphone" /></span>
            <p>Yayınlanan reklam</p>
            <strong>{{ number_format($totals['ads'], 0, ',', '.') }}</strong>
            <small>{{ number_format($totals['active'], 0, ',', '.') }} şu anda yayında</small>
        </article>
        <article class="ad-stat-card">
            <span class="ad-stat-icon violet"><x-filament::icon icon="heroicon-o-eye" /></span>
            <p>Toplam gösterim</p>
            <strong>{{ number_format($totals['impressions'], 0, ',', '.') }}</strong>
            <small>Reklam kartlarının görüntülenmesi</small>
        </article>
        <article class="ad-stat-card">
            <span class="ad-stat-icon green"><x-filament::icon icon="heroicon-o-cursor-arrow-rays" /></span>
            <p>Toplam tıklama</p>
            <strong>{{ number_format($totals['clicks'], 0, ',', '.') }}</strong>
            <small>{{ number_format($totals['ctr'], 2, ',', '.') }}% tıklama oranı</small>
        </article>
        <article class="ad-stat-card">
            <span class="ad-stat-icon amber"><x-filament::icon icon="heroicon-o-banknotes" /></span>
            <p>Toplam harcama</p>
            <strong>{{ number_format($totals['spent'], 2, ',', '.') }} ₺</strong>
            <small>Reklam bütçelerinden kullanılan</small>
        </article>
        <article class="ad-stat-card">
            <span class="ad-stat-icon cyan"><x-filament::icon icon="heroicon-o-document-magnifying-glass" /></span>
            <p>Detay görüntüleme</p>
            <strong>{{ number_format($totals['detail_views'], 0, ',', '.') }}</strong>
            <small>Reklam detay sayfası ziyaretleri</small>
        </article>
        <article class="ad-stat-card">
            <span class="ad-stat-icon rose"><x-filament::icon icon="heroicon-o-book-open" /></span>
            <p>Okuma etkileşimi</p>
            <strong>{{ number_format($totals['reads'], 0, ',', '.') }}</strong>
            <small>En az 15 saniyelik okumalar</small>
        </article>
    </div>

    <section class="ad-analytics-panel">
        <div class="ad-panel-heading">
            <div>
                <h3>Son 14 günlük performans</h3>
                <p>Yayınlanan reklamların günlük gösterim ve tıklama sayıları</p>
            </div>
            <span class="ad-period-label">Son 14 gün</span>
        </div>
        <div class="ad-chart-legend">
            <span><i class="impression-dot"></i> Gösterim</span>
            <span><i class="click-dot"></i> Tıklama</span>
        </div>
        <div class="ad-bar-chart">
            @foreach ($daily as $day)
                <div class="ad-chart-day" title="{{ $day['label'] }} — {{ number_format($day['impressions']) }} gösterim, {{ number_format($day['clicks']) }} tıklama">
                    <div class="ad-bars">
                        <span class="ad-bar impression-bar" style="height: {{ max(2, ($day['impressions'] / $maxDaily) * 100) }}%"></span>
                        <span class="ad-bar click-bar" style="height: {{ max(2, ($day['clicks'] / $maxDaily) * 100) }}%"></span>
                    </div>
                    <small>{{ $day['label'] }}</small>
                </div>
            @endforeach
        </div>
        @if ($totals['impressions'] === 0 && $totals['clicks'] === 0)
            <p class="ad-chart-empty">Henüz gösterim veya tıklama verisi bulunmuyor. Reklamlar yayınlandıkça grafik burada güncellenecek.</p>
        @endif
    </section>

    <section class="ad-analytics-panel ad-list-panel">
        <div class="ad-panel-heading">
            <div>
                <h3>Yayınlanan reklamlar</h3>
                <p>Her reklamın performansını ayrı ayrı inceleyin.</p>
            </div>
            <span class="ad-count-label">{{ number_format($ads->count()) }} reklam</span>
        </div>
        @if ($ads->isEmpty())
            <div class="ad-empty-state">
                <x-filament::icon icon="heroicon-o-megaphone" />
                <strong>Henüz yayınlanan reklam yok</strong>
                <span>Onaylanan reklamlar ve istatistikleri burada listelenecek.</span>
            </div>
        @else
            <div class="ad-table-wrap">
                <table class="ad-performance-table">
                    <thead>
                        <tr>
                            <th>Reklam</th>
                            <th>Gösterim</th>
                            <th>Tıklama</th>
                            <th>Tıklama oranı</th>
                            <th>Detay</th>
                            <th>Harcama</th>
                            <th>Yayın dönemi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ads as $ad)
                            @php
                                $adClicks = (int) $ad->clicks + (int) $ad->card_clicks_count;
                                $adCtr = $ad->impressions > 0 ? round(($adClicks / $ad->impressions) * 100, 2) : 0;
                                $isLive = $ad->starts_at && $ad->ends_at && $ad->starts_at->lte(now()) && $ad->ends_at->gt(now());
                            @endphp
                            <tr>
                                <td>
                                    <div class="ad-name-cell">
                                        @if ($ad->imageUrl())
                                            <img src="{{ $ad->imageUrl() }}" alt="" loading="lazy">
                                        @else
                                            <span class="ad-thumb-placeholder"><x-filament::icon icon="heroicon-o-photo" /></span>
                                        @endif
                                        <span><strong>{{ $ad->title }}</strong><small>{{ $ad->user?->name ?? '—' }}</small></span>
                                    </div>
                                </td>
                                <td class="ad-number">{{ number_format($ad->impressions, 0, ',', '.') }}</td>
                                <td class="ad-number">{{ number_format($adClicks, 0, ',', '.') }}</td>
                                <td><span class="ad-ctr-pill">{{ number_format($adCtr, 2, ',', '.') }}%</span></td>
                                <td class="ad-number">{{ number_format($ad->detail_views_count, 0, ',', '.') }}</td>
                                <td class="ad-number">{{ number_format((float) $ad->spent_amount, 2, ',', '.') }} ₺</td>
                                <td><span class="ad-live-status {{ $isLive ? 'is-live' : 'is-ended' }}">{{ $isLive ? 'Yayında' : 'Süresi doldu / bekliyor' }}</span><small class="ad-date-range">{{ $ad->starts_at?->format('d.m.Y') }} – {{ $ad->ends_at?->format('d.m.Y') }}</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    
    
</x-filament-panels::page>