@extends('layouts.app')

@section('r6', '1')
@section('title', 'Üyeler')

@section('content')
    @php
        $r6FollowingIds = \App\Support\ViewerState::followingIds();
        $r6Offset = ($members->currentPage() - 1) * $members->perPage();
    @endphp
    <section class="kart bas-k">
        <span class="ikon-k"><x-redesign.icon name="trophy" /></span>
        <div class="bk-ic"><h1>Yazar sıralaması</h1><p>Topluluğun en aktif yazarları</p></div>
        <a class="gri" href="{{ route('tasks.index') }}"><x-redesign.icon name="list-checks" />Görevler</a>
    </section>
    <section class="kart">
        <div class="liste">
            @forelse ($members as $member)
                @php($r6Rank = $r6Offset + $loop->iteration)
                <div class="kanal-s">
                    <span @class(['no', 'ilk3' => $r6Rank <= 3])>{{ $r6Rank }}</span>
                    <a href="{{ route('profiles.show', $member) }}" tabindex="-1"><x-redesign.avatar :user="$member" :size="44" /></a>
                    <div>
                        <b><a href="{{ route('profiles.show', $member) }}">{{ $member->displayName() }}</a>@if ($member->hasVerifiedBadge() || $member->hasVerifiedCompanyBadge()) <x-redesign.icon name="badge-check" class="dogru" />@endif</b>
                        <span>{{ number_format($member->posts_count, 0, ',', '.') }} yazı</span>
                    </div>
                    @auth
                        @unless (auth()->user()->is($member))
                            @php($r6Follows = in_array((int) $member->id, $r6FollowingIds, true))
                            <form action="{{ route('users.follow', $member) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $r6Follows ? '1' : '0' }}" data-r6-acik="Takiptesin" data-r6-kapali="Takip et">
                                @csrf
                                <button type="submit" @class(['hap', 'abone', 'oldu' => $r6Follows]) aria-pressed="{{ $r6Follows ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $r6Follows ? 'Takiptesin' : 'Takip et' }}</span></button>
                            </form>
                        @endunless
                    @endauth
                </div>
            @empty
                <p style="padding:8px 0;color:var(--muted)">Henüz üye yok.</p>
            @endforelse
        </div>
        <p class="sag-alt" style="padding:0 20px 16px">Sayfada en çok yazı yayımlayan 50 üye gösterilir.</p>
    </section>
    @include('layouts._pagination', ['paginator' => $members])
@endsection
