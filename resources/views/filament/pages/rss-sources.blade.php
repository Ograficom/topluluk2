<x-filament-panels::page>
    <style>
        .rss-admin{display:grid;gap:18px}
        .rss-admin-card{overflow:hidden;border:0;border-radius:20px;background:var(--og-card)}
        .rss-admin-head{padding:18px 21px;border-bottom:1px solid var(--og-line)}
        .rss-admin-head h3{margin:0;font-size:15px;font-weight:500;color:var(--og-ink)}
        .rss-admin-head p{margin:5px 0 0;font-size:13px;line-height:1.6;color:var(--og-muted)}
        .rss-admin-body{padding:20px}
        .rss-admin-form{display:grid;grid-template-columns:minmax(150px,.7fr) minmax(230px,1.2fr) minmax(150px,.8fr) minmax(150px,.8fr) auto;align-items:end;gap:14px}.rss-admin-publish-settings{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid var(--og-line)}.rss-admin-publish-settings select{min-width:150px;max-width:220px}.rss-admin-publish-settings label{display:flex;align-items:center;gap:6px;font-size:13px;color:var(--og-muted)}.rss-admin-publish-settings .fi-btn{margin-left:auto}
        .rss-admin-list{display:grid}
        .rss-admin-row{display:flex;align-items:center;gap:14px;padding:16px 20px;border-bottom:1px solid var(--og-line)}
        .rss-admin-row:last-child{border-bottom:0}
        .rss-admin-icon{display:grid;place-items:center;flex:0 0 40px;width:40px;height:40px;border-radius:11px;background:var(--og-soft);color:var(--og-accent)}
        .rss-admin-info{min-width:0;flex:1}
        .rss-admin-info strong{display:block;color:var(--og-ink);font-size:13px}
        .rss-admin-info a{display:block;overflow-wrap:anywhere;color:var(--og-muted);font-size:12px;margin-top:3px}
        .rss-admin-meta{display:flex;flex-wrap:wrap;gap:7px;margin-top:5px;color:var(--og-muted);font-size:12px}
        .rss-admin-status{display:inline-flex;align-items:center;gap:5px;border-radius:99px;padding:4px 8px;background:#ecfdf5;color:#047857;font-size:12px;font-weight:500}
        .rss-admin-status.is-off{background:var(--og-chip);color:var(--og-muted)}
        .rss-admin-error{margin-top:6px;color:#b91c1c;font-size:12px;line-height:1.5}
        .rss-admin-actions{display:flex;align-items:center;gap:5px;flex:0 0 auto}
        @media(max-width:760px){.rss-admin-form{grid-template-columns:1fr}.rss-admin-row{align-items:flex-start;flex-wrap:wrap;padding:14px}.rss-admin-actions{width:100%;justify-content:flex-end}.rss-admin-body{padding:15px}.rss-admin-publish-settings{align-items:stretch;flex-direction:column}.rss-admin-publish-settings select{max-width:none;width:100%}.rss-admin-publish-settings .fi-btn{margin-left:0;width:100%}}
        .dark .rss-admin-card{background:var(--og-card);border-color:var(--og-line)}.dark .rss-admin-head{border-color:var(--og-line)}.dark .rss-admin-head h3,.dark .rss-admin-info strong{color:var(--og-ink)}

        /* RSS manager visual refinement */
        .rss-admin{gap:20px}
        .rss-admin-card{border-color:var(--og-line);border-radius:20px;box-shadow:none}
        .rss-admin-head{padding:19px 22px;background:var(--og-card)}
        .rss-admin-head h3{font-size:15px;letter-spacing:-.015em}
        .rss-admin-head p{font-size:13px;color:var(--og-muted)}
        .rss-admin-body{padding:21px 22px}
        .rss-admin-form{gap:16px}
        .rss-admin-form label span{display:inline-block;margin-bottom:7px;color:var(--og-ink);font-size:13px;font-weight:500}
        .rss-admin-form .fi-input,.rss-admin-publish-settings .fi-input{
            min-height:43px;border:1px solid var(--og-line);border-radius:9px;background:var(--og-card);
            padding:9px 12px;color:var(--og-ink);font-size:13px;box-shadow:none;
            transition:border-color .15s ease,box-shadow .15s ease;
        }
        .rss-admin-form .fi-input:focus,.rss-admin-publish-settings .fi-input:focus{
            border-color:var(--og-line);outline:0;box-shadow:0 0 0 3px rgba(37,99,235,.10)
        }
        .rss-admin-form input::placeholder{color:var(--og-muted)}
        .rss-admin-form>div:last-child{padding-top:2px}
        .rss-admin-form>div:last-child label{color:var(--og-muted)!important;font-size:13px!important}
        .rss-admin-form>div:last-child input{width:15px;height:15px}
        .rss-admin-list{padding:5px 0}
        .rss-admin-row{position:relative;align-items:center;gap:15px;padding:18px 20px;border-bottom:1px solid var(--og-line);transition:background .15s ease}
        .rss-admin-row:hover{background:var(--og-card)}
        .rss-admin-icon{width:42px;height:42px;flex-basis:42px;border:1px solid var(--og-line);border-radius:12px;background:var(--og-soft);color:var(--og-accent)}
        .rss-admin-info{padding:1px 0}
        .rss-admin-info strong{font-size:14px;font-weight:500;letter-spacing:-.015em}
        .rss-admin-info>a{width:fit-content;max-width:100%;margin-top:4px;color:var(--og-muted);font-size:12px;text-decoration:none}
        .rss-admin-info>a:hover{color:var(--og-accent);text-decoration:underline}
        .rss-admin-meta{align-items:center;gap:7px 9px;margin-top:8px;font-size:12px}
        .rss-admin-meta>span:nth-child(2){display:none}
        .rss-admin-meta>span:nth-child(1),.rss-admin-meta>span:nth-child(3){color:var(--og-muted)}
        .rss-admin-status{padding:4px 9px;border:1px solid var(--og-line);background:var(--og-chip);color:#16804d;font-size:12px;font-weight:500}
        .rss-admin-status.is-off{border-color:var(--og-line);background:var(--og-chip);color:var(--og-muted)}
        .rss-admin-publish-settings{gap:9px;margin-top:13px;padding-top:13px;border-color:var(--og-line)}
        .rss-admin-publish-settings select{min-width:160px;max-width:210px}
        .rss-admin-publish-settings label{min-height:38px;padding:0 5px;color:var(--og-muted);font-size:12px;font-weight:500}
        .rss-admin-publish-settings label input{width:15px;height:15px}
        .rss-admin-publish-settings .fi-btn{min-height:38px;border:1px solid var(--og-line);border-radius:9px;background:var(--og-card);color:#315d9d;font-size:12px;font-weight:500;box-shadow:none}
        .rss-admin-publish-settings .fi-btn:hover{border-color:var(--og-line);background:var(--og-soft)}
        .rss-admin-actions{gap:4px;padding:5px;border:1px solid var(--og-line);border-radius:10px;background:var(--og-card)}
        .rss-admin-actions .fi-icon-btn{border-radius:7px}
        .rss-admin-actions .fi-icon-btn:hover{background:var(--og-chip)}
        .rss-admin-error{padding:9px 11px;border:1px solid #fee2e2;border-radius:8px;background:#fff7f7}
        .rss-admin-card>.rss-admin-head .fi-btn{min-height:38px;border:1px solid var(--og-line);border-radius:9px;background:var(--og-card);color:var(--og-ink);font-size:13px;font-weight:500;box-shadow:none}
        .rss-admin-card>.rss-admin-head .fi-btn:hover{border-color:var(--og-line);background:var(--og-card)}
        .dark .rss-admin-head{background:var(--og-card)}
        .dark .rss-admin-row:hover{background:var(--og-card)}
        .dark .rss-admin-form .fi-input,.dark .rss-admin-publish-settings .fi-input,.dark .rss-admin-actions{background:var(--og-card);border-color:var(--og-line);color:var(--og-ink)}
        .dark .rss-admin-publish-settings .fi-btn{background:var(--og-chip);border-color:var(--og-line);color:var(--og-ink)}
        @media(max-width:760px){
            .rss-admin-head{padding:16px}
            .rss-admin-body{padding:16px}
            .rss-admin-row{gap:11px;padding:15px 14px}
            .rss-admin-info{flex-basis:calc(100% - 58px)}
            .rss-admin-actions{width:auto;margin-left:auto}
            .rss-admin-publish-settings{padding:13px 0 0}
            .rss-admin-publish-settings select{min-width:0;width:100%;max-width:none}
            .rss-admin-publish-settings label{min-height:34px}
            .rss-admin-publish-settings .fi-btn{width:100%;min-height:40px}
            .rss-admin-card>.rss-admin-head{align-items:flex-start!important}
            .rss-admin-card>.rss-admin-head .fi-btn{flex:0 0 auto}
        }
        @media(max-width:420px){
            .rss-admin-card>.rss-admin-head{flex-direction:column;align-items:stretch!important}
            .rss-admin-card>.rss-admin-head .fi-btn{width:100%}
            .rss-admin-row{align-items:flex-start}
            .rss-admin-actions{margin-left:auto}
            .rss-admin-meta{gap:6px}
        }

    </style>

    <div class="rss-admin">
        <section class="rss-admin-card">
            <header class="rss-admin-head">
                <h3>Yeni RSS kaynağı ekle</h3>
                <p>RSS 2.0 veya Atom 1.0 adresini ekleyin. Yeni içerikler 5 dakikada bir kontrol edilir ve seçtiğiniz yazar/kategoriyle otomatik yayınlanır.</p>
            </header>
            <div class="rss-admin-body">
                <form wire:submit="addSource" class="rss-admin-form">
                    <div>
                        <label for="rssSourceName" class="fi-fo-field-wrp-label"><span class="text-sm font-medium">Kaynak adı</span></label>
                        <input id="rssSourceName" type="text" wire:model="sourceName" maxlength="160" placeholder="Örn. Teknoloji Haberleri" required class="fi-input w-full">
                        @error('sourceName')<p class="text-sm text-danger-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="rssSourceUrl" class="fi-fo-field-wrp-label"><span class="text-sm font-medium">RSS adresi</span></label>
                        <input id="rssSourceUrl" type="url" wire:model="sourceUrl" maxlength="2048" placeholder="https://example.com/feed.xml" required class="fi-input w-full">
                        @error('sourceUrl')<p class="text-sm text-danger-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="rssAuthor" class="fi-fo-field-wrp-label"><span class="text-sm font-medium">Yayın yazarı</span></label>
                        <select id="rssAuthor" wire:model="authorId" required class="fi-input w-full">
                            <option value="">Yazar seçin</option>
                            @foreach ($this->authors() as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                        </select>
                        @error('author_id')<p class="text-sm text-danger-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="rssChannel" class="fi-fo-field-wrp-label"><span class="text-sm font-medium">Kategori</span></label>
                        <select id="rssChannel" wire:model="channelId" required class="fi-input w-full">
                            <option value="">Kategori seçin</option>
                            @foreach ($this->channels() as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                        </select>
                        @error('channel_id')<p class="text-sm text-danger-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <x-filament::button type="submit" icon="heroicon-o-plus">Kaynağı ekle</x-filament::button>
                    <div style="grid-column:1/-1">
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;color:#475569">
                            <input type="checkbox" wire:model="autoPublish" style="accent-color:var(--og-accent)">
                            Yeni RSS içeriklerini otomatik olarak yayınla
                        </label>
                    </div>
                </form>
            </div>
        </section>

        <section class="rss-admin-card">
            <header class="rss-admin-head" style="display:flex;align-items:center;justify-content:space-between;gap:12px">
                <div><h3>Eklenen kaynaklar</h3><p>Kaynakları etkinleştirin, güncelleyin veya kaldırın.</p></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                <x-filament::button color="gray" icon="heroicon-o-arrow-path" wire:click="refreshAll" wire:loading.attr="disabled">Tümünü güncelle</x-filament::button>
                    <x-filament::button color="danger" icon="heroicon-o-trash" wire:click="deleteAllSources" wire:confirm="Tüm RSS kaynakları ve kayıtlı RSS öğeleri kalıcı olarak silinecek. Yayımlanmış yazılar korunacak. Emin misiniz?" wire:loading.attr="disabled" :disabled="! \App\Models\RssSource::query()->exists()" style="color:#dc2626">Kaynakları sil</x-filament::button>
                    <x-filament::button color="danger" icon="heroicon-o-trash" wire:click="deleteAllRssPosts" wire:confirm="RSS ile yayımlanan bağlantılı gönderiler kalıcı olarak silinecek ve otomatik yayın kapatılacak. RSS kaynakları ve diğer gönderiler korunacak. Emin misiniz?" wire:loading.attr="disabled" :disabled="! \App\Models\RssItem::query()->whereNotNull('published_post_id')->exists()" style="color:#dc2626">RSS gönderilerini sil</x-filament::button>
                </div>
            </header>
            <div class="rss-admin-list">
                @forelse ($this->sources() as $source)
                    <div class="rss-admin-row" wire:key="rss-source-{{ $source->id }}">
                        <span class="rss-admin-icon"><x-filament::icon icon="heroicon-o-rss" /></span>
                        <div class="rss-admin-info">
                            <strong>{{ $source->name }}</strong>
                            <a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">{{ $source->url }}</a>
                            <div class="rss-admin-meta">
                                <span>{{ number_format($source->items_count) }} içerik</span>
                                <span>·</span>
                                <span>{{ $source->last_fetched_at?->format('d.m.Y H:i') ?? 'Henüz güncellenmedi' }}</span>
                                <span class="rss-admin-status {{ $source->is_active ? '' : 'is-off' }}">{{ $source->is_active ? 'Etkin' : 'Duraklatıldı' }}</span>
                                <span class="rss-admin-status {{ $source->auto_publish ? '' : 'is-off' }}">{{ $source->auto_publish ? 'Otomatik yayın açık' : 'Otomatik yayın kapalı' }}</span>
                            </div>

                            @if ($source->last_error)
                                <p class="rss-admin-error">{{ $source->last_error }}</p>
                            @endif
                        </div>
                        <div class="rss-admin-actions">
                            <x-filament::button size="sm" color="gray" tag="a" href="{{ \App\Filament\Pages\RssSourceManage::getUrl(['record' => $source->id]) }}">Kaynağı yönet</x-filament::button>
                            <x-filament::icon-button icon="heroicon-o-arrow-path" color="gray" tooltip="Şimdi güncelle" wire:click="refreshSource({{ $source->id }})" />
                            <x-filament::icon-button icon="{{ $source->is_active ? 'heroicon-o-pause' : 'heroicon-o-play' }}" color="gray" tooltip="{{ $source->is_active ? 'Duraklat' : 'Etkinleştir' }}" wire:click="toggleSource({{ $source->id }})" />
                            <x-filament::icon-button icon="heroicon-o-trash" color="danger" tooltip="Kaynağı sil" wire:click="deleteSource({{ $source->id }})" wire:confirm="Bu RSS kaynağı ve kayıtlı içerikleri silinsin mi?" />
                        </div>
                    </div>
                @empty
                    <div style="padding:32px 20px;text-align:center;color:var(--og-muted);font-size:13px">Henüz RSS kaynağı eklenmedi.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
