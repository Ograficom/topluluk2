@extends('layouts.app')
@section('r6', '1')
@section('title', 'Ortak gönderiler')
@section('content')
    <section class="kart card card-body" style="padding:20px">
        <h1 style="font-size:20px;margin-bottom:12px">Ortak gönderiler</h1>
        @forelse ($posts as $post)
            <div style="padding:12px 0;border-bottom:1px solid var(--line,var(--border-color,#ddd))">
                <a href="{{ route('posts.show', $post) }}" style="font-weight:600">{{ $post->title }}</a>
                <p style="font-size:13px;color:var(--muted,var(--color-gray))">{{ $post->user?->displayName() }} · {{ $post->collaborators->first()?->pivot->accepted_at ? 'Ortak yazar' : 'Davet bekliyor' }}</p>
                @include('posts._collaboration-actions', ['post' => $post])
            </div>
        @empty
            <p>Henüz ortak gönderin veya davetin yok.</p>
        @endforelse
        {{ $posts->links() }}
    </section>
@endsection
