{{-- E-posta adresi doğrulama bağlantısı (AppServiceProvider → VerifyEmail). --}}
@extends('emails.layouts.ografi')

@section('title', $brandName.' | E-posta doğrulama')
@section('preheader', $brandName.' hesabını etkinleştirmek için e-posta adresini doğrula.')
@section('eyebrow', 'Hesap doğrulama')
@section('footer_note', 'Bu hesabı sen oluşturmadıysan e-postayı yok sayabilirsin; hesap doğrulanmaz.')

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;">
        <tr><td width="48" height="48" align="center" valign="middle" style="width:48px;height:48px;border-radius:24px;background:#EAF3FF;color:#0B5DD7;font-size:22px;line-height:48px;">✉️</td></tr>
    </table>
    <x-mail.heading>E-posta adresini doğrula</x-mail.heading>
    <x-mail.text>Merhaba{{ filled($user->name ?? null) ? ' '.$user->name : '' }},</x-mail.text>
    <x-mail.text :muted="true">{{ $brandName }} topluluğuna hoş geldin! Üyeliğini tamamlamak ve hesabını güvence altına almak için e-posta adresini doğrulaman yeterli.</x-mail.text>
    <x-mail.button :url="$url">E-posta adresimi doğrula</x-mail.button>
    <x-mail.notice tone="info">Bu bağlantı güvenliğin için sınırlı bir süre geçerlidir.</x-mail.notice>
    <x-mail.divider />
    <x-mail.link-fallback :url="$url" />
@endsection
