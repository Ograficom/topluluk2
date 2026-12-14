{{-- Haftalık özet (App\Mail\WeeklyDigest). --}}
@extends('emails.layouts.ografi')

@section('title', $siteName.' haftalık özet')
@section('preheader', $personal ? 'Takip ettiklerinden bu haftanın en çok okunan yazıları' : 'Bu hafta OgraFi’de en çok ilgi gören yazılar')
@section('eyebrow', 'Haftalık özet · '.$weekLabel)
@section('footer_note', 'Bu e-postayı Ayarlar › Bildirimler’de haftalık özeti açtığın için alıyorsun.')
@section('footer_links')
    <a href="{{ $unsubscribeUrl }}" class="og-link" style="color:#0B5DD7;text-decoration:none;font-weight:500;">Haftalık özetten ayrıl</a>
    <span style="color:#ADADAD;">&nbsp;·&nbsp;</span>
    <a href="{{ $settingsUrl }}" class="og-link" style="color:#0B5DD7;text-decoration:none;font-weight:500;">Bildirim ayarları</a>
@endsection

@section('content')
    <x-mail.heading :eyebrow="$personal ? 'Senin için seçtiklerimiz' : 'Haftanın öne çıkanları'">Merhaba {{ $recipientName }}!</x-mail.heading>
    <x-mail.text :muted="true">
        @if ($personal)
            Takip ettiğin yazarlar, abone olduğun kanallar ve etiketlerden bu haftanın en çok ilgi gören yazıları:
        @else
            Bu hafta OgraFi’de en çok ilgi gören yazılar. Yazarları, kanalları ve etiketleri takip ettikçe bu liste sana göre şekillenir.
        @endif
    </x-mail.text>

    @foreach ($posts as $post)
        @php
            $cover = $post->socialPreviewImageUrl();
            $excerpt = \Illuminate\Support\Str::limit(trim(strip_tags((string) $post->excerpt)), 150);
            $postUrl = route('posts.show', $post);
            $minutes = \App\Support\ReadingTime::minutes($post);
        @endphp
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="og-chip" style="margin:0 0 16px;background:#F2F2F2;border:1px solid #F2F2F2;border-radius:20px;">
            @if ($cover && ! $post->is_adult)
                <tr>
                    <td style="padding:0;">
                        <a href="{{ $postUrl }}" style="display:block;text-decoration:none;">
                            <img src="{{ $cover }}" alt="" width="526" style="display:block;width:100%;max-width:526px;height:auto;max-height:250px;object-fit:cover;border:0;border-radius:20px 20px 0 0;">
                        </a>
                    </td>
                </tr>
            @endif
            <tr>
                <td style="padding:16px 20px 18px;">
                    <div class="og-muted" style="font-size:13px;line-height:18px;color:#595959;">
                        <strong style="font-weight:500;">{{ $post->user?->displayName() ?? 'OgraFi yazarı' }}</strong>@if ($post->channel) · {{ $post->channel->name }}@endif
                    </div>
                    <a href="{{ $postUrl }}" class="og-ink" style="display:block;padding-top:6px;font-size:18px;line-height:24px;font-weight:700;letter-spacing:-.2px;color:#000000;text-decoration:none;">{{ $post->title }}</a>
                    @if ($excerpt !== '')
                        <p class="og-muted" style="margin:6px 0 0;font-size:14px;line-height:21px;color:#595959;">{{ $excerpt }}</p>
                    @endif
                    <div class="og-muted" style="padding-top:10px;font-size:12px;line-height:16px;color:#595959;">
                        👁 {{ number_format((int) $post->views, 0, ',', '.') }}&nbsp;&nbsp;💬 {{ number_format((int) $post->comments_count, 0, ',', '.') }}@if ($minutes)&nbsp;&nbsp;⏱ {{ $minutes }} dk okuma @endif
                    </div>
                </td>
            </tr>
        </table>
    @endforeach

    <x-mail.button :url="url('/')" align="center">Daha fazlası için OgraFi’ye git</x-mail.button>
@endsection
