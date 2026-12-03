@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('title', 'İstatistikler')

@section('content')
    <div
        id="stats-data"
        hidden
        data-news-num="{{ $totalPosts }}"
        data-news-allow="{{ $publishedPosts }}"
        data-news-main="{{ $publishedPosts }}"
        data-news-moder="{{ $postsInModeration }}"
        data-news-day="{{ $postsByPeriod['day'] }}"
        data-news-week="{{ $postsByPeriod['week'] }}"
        data-news-month="{{ $postsByPeriod['month'] }}"
        data-comm-num="{{ $totalComments }}"
        data-comm-day="{{ $commentsByPeriod['day'] }}"
        data-comm-week="{{ $commentsByPeriod['week'] }}"
        data-comm-month="{{ $commentsByPeriod['month'] }}"
        data-user-num="{{ $totalUsers }}"
        data-user-banned="0"
        data-user-day="{{ $usersByPeriod['day'] }}"
        data-user-week="{{ $usersByPeriod['week'] }}"
        data-user-month="{{ $usersByPeriod['month'] }}"
        data-users-online="0"
    ></div>
    @include('r6.sayfa-basi', ['ikon' => 'chart-column', 'baslik' => 'İstatistikler', 'aciklama' => 'Yayın, üye ve yorumların döneme göre dağılımı'])
    <div class="kpi-s">
        <div class="kpi"><span><x-redesign.icon name="file-text" />Yazılar</span><b>{{ number_format($totalPosts, 0, ',', '.') }}</b><small>Bu ay {{ number_format($postsByPeriod['month'], 0, ',', '.') }}</small></div>
        <div class="kpi"><span><x-redesign.icon name="message-circle" />Yorumlar</span><b>{{ number_format($totalComments, 0, ',', '.') }}</b><small>Bu ay {{ number_format($commentsByPeriod['month'], 0, ',', '.') }}</small></div>
        <div class="kpi"><span><x-redesign.icon name="users" />Üyeler</span><b>{{ number_format($totalUsers, 0, ',', '.') }}</b><small>Bu ay {{ number_format($usersByPeriod['month'], 0, ',', '.') }}</small></div>
    </div>
    <section class="kart grafik-k">
        <h2>Zaman içinde</h2>
        <p class="acik-g">Yayın, üye ve yorum sayıları</p>
        <div id="statsTimelineChart" class="stats__chart-canvas stats__chart-canvas--wide"></div>
    </section>
    <section class="kart grafik-k">
        <h2>Yayınlar</h2>
        <p class="acik-g">Yayınların genel durumu</p>
        <div id="statsPostsChart" class="stats__chart-canvas"></div>
    </section>
    <div class="iki" style="margin-top:0">
        <section class="kart grafik-k">
            <h2>Üyeler</h2>
            <p class="acik-g">Kayıt sayıları dönemlere göre</p>
            <div id="statsUsersChart" class="stats__chart-canvas stats__chart-canvas--compact"></div>
        </section>
        <section class="kart grafik-k">
            <h2>Yorumlar</h2>
            <p class="acik-g">Yorum etkinliği dönemlere göre</p>
            <div id="statsCommentsChart" class="stats__chart-canvas stats__chart-canvas--compact"></div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/stats.js') }}"></script>
@endpush
