@extends('layouts.app')

{{--
    Görevler (yeni tasarım, tasarım 6'nın gorevler.html'i). Veriler TaskController@index'ten: tasks (task, participation,
    progress, target, completed, percent), period, leaderboard, myCompletions, myScore. Başvuru formu (tasks.submit), dönem
    sekmeleri ve "Göreve başla" betiği eski görünümdeki gibi.
    Düzen 'genis': sağdaki liderlik tablosu ve rozetler sitenin ortak sağ sütunu değil, bu sayfanın kendi sütunu (640 + 320);
    dar ekranda ve telefonda görevlerin altına iner.
--}}

@section('r6', '1')
@section('r6-duzen', 'genis')
@section('title', 'Topluluk görevleri ve liderlik tablosu')
@section('description', 'OgraFi topluluk görevlerini tamamla, puan kazan ve liderlik tablosunda yüksel.')

@section('content')
    @php
        $r6Ben = auth()->user();
        $r6Disk = \Illuminate\Support\Facades\Storage::disk('public');
        $r6Rozetler = collect(\App\Models\ReputationSetting::current()->reward_badges ?? [])
            ->filter(fn ($rozet) => is_array($rozet) && filled($rozet['name'] ?? null))
            ->values();
        // Kazanılan rozetler, profildeki gibi: puan eşiğine ulaşılanlar ve görev tamamlanınca verilenler.
        $r6Kazanilan = $r6Rozetler
            ->filter(fn ($rozet) => (int) ($rozet['required_points'] ?? 0) <= (int) $myScore)
            ->pluck('name')
            ->merge($myCompletions->pluck('badge')->filter(fn ($rozet) => is_array($rozet) && filled($rozet['name'] ?? null))->pluck('name'))
            ->unique()
            ->values()
            ->all();
        $r6GorevRozetleri = $myCompletions->pluck('badge')
            ->filter(fn ($rozet) => is_array($rozet) && filled($rozet['name'] ?? null))
            ->reject(fn ($rozet) => $r6Rozetler->contains('name', $rozet['name']))
            ->unique('name')
            ->values();
        $r6TumRozetler = $r6Rozetler->concat($r6GorevRozetleri);
        $r6Tarih = function ($deger): string {
            $tarih = \Illuminate\Support\Carbon::parse($deger)->locale('tr');
            $bicim = $tarih->year === now()->year ? 'D MMMM' : 'D MMMM YYYY';

            return $tarih->isoFormat($tarih->format('H:i') === '00:00' ? $bicim : $bicim.', HH:mm');
        };
        $r6Birim = fn (string $etkinlik): string => match ($etkinlik) {
            'posts' => 'yazı', 'comments' => 'yorum', 'follow_members' => 'üye', 'login_streak' => 'gün', default => 'tamamlanma',
        };
        $r6EtkinlikIkon = [
            'comments' => 'message-circle', 'posts' => 'pencil', 'follow_members' => 'user-plus', 'login_streak' => 'calendar-days',
            'registration' => 'user-check', 'profile_complete' => 'user-round', 'two_factor' => 'shield-check',
            'avatar_added' => 'image-plus', 'avatar_changed' => 'image', 'social_follow' => 'at-sign', 'event' => 'party-popper',
        ];
        $r6Siralama = $r6Ben ? $leaderboard->search(fn ($uye) => $uye->is($r6Ben)) : false;
        $r6BenimPuan = (int) $myScore;
        if ($r6Ben && $r6Siralama !== false) {
            $r6BenimPuan = (int) ($leaderboard[$r6Siralama]->reputation_score ?? 0);
        } elseif ($r6Ben && $period !== 'all') {
            $r6BenimPuan = (int) $r6Ben->reputationTransactions()
                ->where('created_at', '>=', $period === 'week' ? now()->startOfWeek() : now()->startOfMonth())
                ->sum('points');
        }
        $r6Gorunen = 5;
    @endphp

    <div class="gorev-duzen">
        <div class="gorev-ana">
            <section class="kart bas-k">
                <span class="ikon-k"><x-redesign.icon name="trophy" /></span>
                <div class="bk-ic"><h1>Görevler</h1><p>Tamamladığın görevlerin ödülleri otomatik hesabına eklenir.</p></div>
                @if ($r6Ben)
                    <span class="cip-d yesil puan-c" title="Toplam puanın">{{ number_format((int) $myScore, 0, ',', '.') }} puan</span>
                @endif
            </section>

            @if (session('task_status'))
                <div class="durum-m" role="status" data-ografi-toast-flash="success"><x-redesign.icon name="circle-check" />{{ session('task_status') }}</div>
            @endif
            @if ($errors->has('external_username'))
                <div class="durum-m hata" role="alert" data-ografi-toast-flash="error"><x-redesign.icon name="circle-alert" />{{ $errors->first('external_username') }}</div>
            @endif

            @if ($tasks->isEmpty())
                @include('r6.bos', ['ikon' => 'list-checks', 'baslik' => 'Henüz aktif görev yok', 'aciklama' => 'Yeni görevler burada yayınlandığında görebileceksin.'])
            @else
                <section class="kart gorev-k">
                    <div class="sayfa-bas"><h2>Aktif görevler</h2><span class="cip-d">{{ $tasks->count() }} görev</span></div>
                    @guest
                        <p class="gorev-giris"><x-redesign.icon name="log-in" /><span><a href="{{ route('login') }}">Giriş yap</a> ve görev ilerlemeni takip et.</span></p>
                    @endguest
                    <div class="gorev-liste">
                        @foreach ($tasks as $item)
                            @php
                                $task = $item['task'];
                                $r6Etkinlik = (string) ($task['activity'] ?? 'comments');
                                $manualTask = in_array($r6Etkinlik, ['event', 'social_follow'], true);
                                $hasActionUrl = filled($task['action_url'] ?? null) && in_array(parse_url($task['action_url'], PHP_URL_SCHEME), ['http', 'https'], true);
                                $r6Basladi = ! filled($task['starts_at'] ?? null) || now()->gte($task['starts_at']);
                                $r6Bitmedi = ! filled($task['ends_at'] ?? null) || now()->lte($task['ends_at']);
                                $r6Acik = $r6Basladi && $r6Bitmedi;
                                $startRequired = auth()->check() && $manualTask && $hasActionUrl && filled($task['key'] ?? null)
                                    && ! $item['completed'] && ! $item['participation'] && $r6Acik;
                                $badge = filled($task['reward_badge'] ?? null) ? $r6Rozetler->firstWhere('name', $task['reward_badge']) : null;
                                $r6Ikon = $r6EtkinlikIkon[$r6Etkinlik] ?? 'list-checks';
                                if ($r6Etkinlik === 'social_follow' && $hasActionUrl) {
                                    $r6Host = (string) parse_url($task['action_url'], PHP_URL_HOST);
                                    $r6Ikon = str_contains($r6Host, 'instagram.') ? 'instagram' : (str_contains($r6Host, 'youtube.') || str_contains($r6Host, 'youtu.be') ? 'youtube' : $r6Ikon);
                                }
                            @endphp
                            <div @class(['gorev', 'tamam' => $item['completed'], 'kapali' => ! $item['completed'] && ! $r6Acik])
                                @if ($startRequired) data-task-start-key="{{ auth()->id() }}:{{ $task['key'] }}" @endif>
                                <span class="ikon-k">
                                    @if ($badge && filled($badge['image'] ?? null))
                                        <img src="{{ $r6Disk->url($badge['image']) }}" alt="">
                                    @else
                                        <x-redesign.icon :name="$r6Ikon" />
                                    @endif
                                </span>
                                <div class="g">
                                    <div class="s1"><h3>{{ $task['title'] }}</h3><span class="puan">+{{ number_format((int) ($task['reward_points'] ?? 0), 0, ',', '.') }} puan</span></div>
                                    @if (filled($task['description'] ?? null))
                                        <p>{{ $task['description'] }}</p>
                                    @else
                                        <p>{{ \App\Services\CommunityTaskService::ACTIVITIES[$r6Etkinlik] ?? 'Görev' }} · {{ $item['target'] }} adet</p>
                                    @endif

                                    @unless ($manualTask)
                                        <div @class(['ilerleme', 'yesil' => $item['completed']]) role="progressbar" aria-label="İlerleme" aria-valuenow="{{ $item['progress'] }}" aria-valuemin="0" aria-valuemax="{{ $item['target'] }}"><i style="width:{{ $item['percent'] }}%"></i></div>
                                        <div class="ilr-y">
                                            <span>{{ $item['progress'] }} / {{ $item['target'] }} {{ $r6Birim($r6Etkinlik) }}</span>
                                            @if ($item['completed'])
                                                <span class="cip-d yesil"><x-redesign.icon name="check" />Tamamlandı</span>
                                            @elseif (filled($task['ends_at'] ?? null))
                                                <span>Bitiş: {{ $r6Tarih($task['ends_at']) }}</span>
                                            @endif
                                        </div>
                                    @endunless

                                    @php
                                        $r6Meta = filled($badge) || ($manualTask && filled($task['ends_at'] ?? null)) || ! $r6Basladi
                                            || ($manualTask && ! $item['completed'] && ! $item['participation'] && ! $r6Acik && auth()->check());
                                    @endphp
                                    @if ($r6Meta)
                                        <div class="meta">
                                            @if ($badge)
                                                <span>
                                                    @if (filled($badge['image'] ?? null))
                                                        <img class="rozet-k" src="{{ $r6Disk->url($badge['image']) }}" alt="" width="16" height="16" loading="lazy">
                                                    @else
                                                        <x-redesign.icon name="award" />
                                                    @endif
                                                    Kazanılacak rozet: {{ $badge['name'] }}
                                                </span>
                                            @endif
                                            @if ($manualTask && ! $item['completed'] && ! $item['participation'] && ! $r6Acik && auth()->check())
                                                <span><x-redesign.icon name="ban" />Bu görev şu anda başvuru almıyor.</span>
                                            @endif
                                            @if (! $r6Basladi)
                                                <span><x-redesign.icon name="calendar" />Başlangıç: {{ $r6Tarih($task['starts_at']) }}</span>
                                            @elseif ($manualTask && filled($task['ends_at'] ?? null))
                                                <span><x-redesign.icon name="calendar" />Bitiş: {{ $r6Tarih($task['ends_at']) }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($item['completed'])
                                        <div class="tamam-m"><x-redesign.icon name="circle-check" />Görevin onaylandı ve ödülün hesabına eklendi.</div>
                                    @elseif ($manualTask && auth()->check() && $item['participation'])
                                        @php
                                            $r6Durum = $item['participation']->status;
                                            $r6DurumIkon = ['approved' => 'circle-check', 'rejected' => 'circle-x'][$r6Durum] ?? 'hourglass';
                                            $r6DurumMetin = ['approved' => 'Başvurun onaylandı.', 'rejected' => 'Başvurun reddedildi.'][$r6Durum] ?? 'Başvurun yönetici onayı bekliyor.';
                                        @endphp
                                        <div @class(['durum-y', 'tamam-m' => $r6Durum === 'approved', 'hata-m' => $r6Durum === 'rejected']) role="status">
                                            <x-redesign.icon :name="$r6DurumIkon" />{{ $r6DurumMetin }}
                                        </div>
                                    @elseif ($manualTask && auth()->guest())
                                        <p class="not-y">Görevi tamamladıktan sonra giriş yaparak başvuru gönder.</p>
                                    @endif

                                    @php
                                        $r6Form = $manualTask && auth()->check() && ! $item['completed'] && ! $item['participation'] && filled($task['key'] ?? null) && $r6Acik;
                                    @endphp
                                    @if ($hasActionUrl || $r6Form)
                                        <div class="eylem">
                                            @if ($hasActionUrl)
                                                <a class="gri" href="{{ $task['action_url'] }}" target="_blank" rel="noopener noreferrer" @if ($startRequired) data-task-start @endif><x-redesign.icon name="external-link" /><span data-task-start-label>{{ $item['completed'] || $item['participation'] ? 'Görev bağlantısını aç' : 'Göreve başla' }}</span></a>
                                            @endif
                                            @if ($r6Form)
                                                <div class="r6-form-ic" @if ($startRequired) data-task-completion hidden @endif>
                                                    <form class="r6-form-ic" action="{{ route('tasks.submit', ['taskKey' => $task['key']]) }}" method="POST">
                                                        @csrf
                                                        @if ($r6Etkinlik === 'social_follow')
                                                            <label class="girdi" for="task-social-{{ $loop->index }}">
                                                                <x-redesign.icon name="at-sign" />
                                                                <input id="task-social-{{ $loop->index }}" name="external_username" maxlength="100" placeholder="Sosyal medya kullanıcı adın" aria-label="Sosyal medya kullanıcı adın" required>
                                                            </label>
                                                        @endif
                                                        <button type="submit" class="mavi">Görevi tamamladım</button>
                                                    </form>
                                                    <span class="not-y">Yönetici kontrolünden sonra ödülün verilir.</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($r6Ben && $myCompletions->isNotEmpty())
                <section class="kart bolum-k gorev-gecmis">
                    <h2>Tamamladığım görevler</h2>
                    <div class="gg-liste">
                        @foreach ($myCompletions as $completion)
                            <div class="bilgi-s">
                                <span class="gg-ad"><x-redesign.icon name="circle-check" /><span>{{ $completion->task_name }}@if ($completion->completed_at)<small>{{ $completion->completed_at->locale('tr')->isoFormat('D MMMM YYYY, HH:mm') }}</small>@endif</span></span>
                                <b>+{{ number_format((int) $completion->reward_points, 0, ',', '.') }} puan</b>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="gorev-sag" aria-label="Liderlik tablosu ve rozetler">
            <section class="kutu lider-k">
                <h3>Liderlik tablosu<a href="{{ route('members.index') }}">Tümü</a></h3>
                <nav class="seg" aria-label="Sıralama dönemi">
                    @foreach (['all' => 'Tüm zamanlar', 'month' => 'Bu ay', 'week' => 'Bu hafta'] as $value => $label)
                        <a href="{{ route('tasks.index', ['period' => $value]) }}" @class(['aktif' => $period === $value]) @if ($period === $value) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <p class="lider-not">Seçilen dönemde kazanılan net puana göre</p>
                @if ($leaderboard->isEmpty())
                    <p class="lider-not">Henüz sıralama için yeterli veri yok.</p>
                @else
                    <div data-r6-daha-k>
                        <ol class="lider-l">
                            @foreach ($leaderboard as $member)
                                <li @class(['lider', 'ben-s' => $r6Ben && $member->is($r6Ben)]) @if ($loop->index >= $r6Gorunen) data-r6-gizli hidden @endif>
                                    <span @class(['no', 'ilk3' => $loop->iteration <= 3])>{{ $loop->iteration }}</span>
                                    <a class="kim" href="{{ route('profiles.show', $member->username ?: $member->id) }}" title="{{ '@'.$member->publicUsername() }}">
                                        <x-redesign.avatar :user="$member" :size="32" />
                                        <b>{{ $member->displayName() }}</b>
                                    </a>
                                    <span class="pn">{{ number_format((int) ($member->reputation_score ?? 0), 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ol>
                        @if ($leaderboard->count() > $r6Gorunen)
                            <button type="button" class="lider-daha" data-r6-daha><x-redesign.icon name="chevron-down" />İlk {{ $leaderboard->count() }} üyeyi göster</button>
                        @endif
                    </div>
                    @if ($r6Ben && ($r6Siralama === false || $r6Siralama >= $r6Gorunen))
                        <div class="lider ben-s ben-ozet">
                            <span class="no">{{ $r6Siralama === false ? '—' : $r6Siralama + 1 }}</span>
                            <span class="kim"><x-redesign.avatar :user="$r6Ben" :size="32" /><b>Sen</b></span>
                            <span class="pn">{{ number_format($r6BenimPuan, 0, ',', '.') }}</span>
                        </div>
                    @endif
                @endif
            </section>

            @if ($r6Ben && $r6TumRozetler->isNotEmpty())
                <section class="kutu rozet-k">
                    <h3>Rozetlerin</h3>
                    <div class="rozet-s">
                        @foreach ($r6TumRozetler as $rozet)
                            @php
                                $r6Var = in_array($rozet['name'], $r6Kazanilan, true);
                                $r6RozetIkon = filled($rozet['icon'] ?? null) && isset(\App\Support\RedesignIcons::PATHS[$rozet['icon']]) ? $rozet['icon'] : 'award';
                                $r6RozetBaslik = $rozet['name'].(isset($rozet['required_points']) ? ' · '.number_format((int) $rozet['required_points'], 0, ',', '.').' puan' : '').(filled($rozet['description'] ?? null) ? ' · '.$rozet['description'] : '').($r6Var ? '' : ' · henüz kazanılmadı');
                            @endphp
                            <div @class(['kilit' => ! $r6Var]) title="{{ $r6RozetBaslik }}">
                                <i>
                                    @if (filled($rozet['image'] ?? null))
                                        <img src="{{ $r6Disk->url($rozet['image']) }}" alt="" loading="lazy">
                                    @else
                                        <x-redesign.icon :name="$r6RozetIkon" />
                                    @endif
                                </i>
                                {{ $rozet['name'] }}
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    // Sitenin "Göreve başla" betiği: dış bağlantı açılıp sayfaya dönülünce "Görevi tamamladım" formu görünür.
    const cards = Array.from(document.querySelectorAll('[data-task-start-key]'));
    const pending = new Set();
    const prefix = 'ografi:task-start:';
    function reveal(card) {
        const form = card.querySelector('[data-task-completion]');
        const link = card.querySelector('[data-task-start]');
        if (form) form.hidden = false;
        if (link) (link.querySelector('[data-task-start-label]') || link).textContent = 'Görev bağlantısını tekrar aç';
        pending.delete(card);
    }
    function stored(card) {
        try { return localStorage.getItem(prefix + card.dataset.taskStartKey) === '1'; }
        catch (_) { return false; }
    }
    function revealReturning() {
        if (document.visibilityState === 'hidden') return;
        pending.forEach(reveal);
    }
    for (const card of cards) {
        const link = card.querySelector('[data-task-start]');
        if (!link) continue;
        if (stored(card)) reveal(card);
        link.addEventListener('click', () => {
            try { localStorage.setItem(prefix + card.dataset.taskStartKey, '1'); } catch (_) {}
            pending.add(card);
        });
    }
    window.addEventListener('focus', revealReturning);
    window.addEventListener('pageshow', revealReturning);
    document.addEventListener('visibilitychange', revealReturning);
    // Bazı telefon tarayıcıları dış uygulamayı focus olayı olmadan açar; sonraki dokunuş da formu gösterir.
    document.addEventListener('pointerdown', revealReturning, { capture: true });
    document.addEventListener('keydown', revealReturning, { capture: true });
})();
</script>
@endpush
