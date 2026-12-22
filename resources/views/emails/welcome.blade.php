{{-- Hoş geldin e-postası (App\Mail\WelcomeMail). --}}
@php
    $heroImage = 'hosgeldin.png';
    $heroLarge = true;
    $steps = [
        ['Profilini tamamla', 'Fotoğraf ve kısa bir tanıtım ekle, diğer üyeler seni tanısın.', route('settings.edit', ['tab' => 'profile'])],
        ['Yazarları ve kanalları takip et', 'Takip ettikçe gördüğün içerikler sana göre şekillenir.', route('channels.index')],
        ['İlk yorumunu yaz', 'İlgini çeken bir yazı seç ve sohbete katıl.', route('posts.index')],
    ];
@endphp
@extends('emails.layouts.ografi-kapak')

@section('title', $siteName.' topluluğuna hoş geldin')
@section('preheader', 'Hesabın hazır. Akışını üç adımda kur.')
@section('hero_title', $recipientName ? 'Topluluğa hoş geldin, '.$recipientName : 'Topluluğa hoş geldin')
@section('hero_text', 'Hesabın hazır. Okumaya, yorum yazmaya ve kendi yazılarını paylaşmaya hemen başlayabilirsin.')
@section('footer_note', 'Bu e-postayı '.$siteName.'’ye üye olduğun için alıyorsun.')

@section('content')
    <h2 class="og-ink" style="margin:0 0 8px;font-size:22px;line-height:28px;font-weight:700;letter-spacing:-.4px;color:#000000;">Akışını üç adımda kur</h2>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">
        @foreach ($steps as [$stepTitle, $stepText, $stepUrl])
            @php $line = $loop->last ? '' : 'border-bottom:1px solid #E5E5E5;'; @endphp
            <tr>
                <td class="{{ $loop->last ? '' : 'og-step' }} og-link" width="44" valign="top" style="width:44px;padding:18px 0;{{ $line }}font-size:28px;line-height:28px;font-weight:700;color:#0B5DD7;">{{ $loop->iteration }}</td>
                <td class="{{ $loop->last ? '' : 'og-step' }}" valign="top" style="padding:18px 0;{{ $line }}">
                    <a href="{{ $stepUrl }}" target="_blank" class="og-ink" style="display:block;font-size:17px;line-height:24px;font-weight:700;color:#000000;text-decoration:none;">{{ $stepTitle }}</a>
                    <div class="og-muted" style="padding-top:4px;font-size:15px;line-height:23px;color:#595959;">{{ $stepText }}</div>
                </td>
            </tr>
        @endforeach
    </table>
    <x-mail.button :url="url('/')">{{ $siteName }}’yi keşfet</x-mail.button>
@endsection
