{{--
    Tek kullanımlık doğrulama kodu e-postası (kayıt, iletişim formu vb.).
    Değişkenler: $code, $heading, $lead, $eyebrow?, $expiresText?, $brandName?
--}}
@extends('emails.layouts.ografi')

@section('title', $heading)
@section('preheader', 'Kodun: '.$code.' · '.($expiresText ?? '10 dakika geçerli'))
@section('eyebrow', $eyebrow ?? 'Doğrulama kodu')
@section('footer_note', 'Bu isteği sen yapmadıysan e-postayı yok sayabilirsin. Kodu kimseyle paylaşma; OgraFi ekibi kodunu asla sormaz.')

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;">
        <tr><td width="48" height="48" align="center" valign="middle" style="width:48px;height:48px;border-radius:24px;background:#EAF3FF;color:#0B5DD7;font-size:22px;line-height:48px;">🔑</td></tr>
    </table>
    <x-mail.heading>{{ $heading }}</x-mail.heading>
    <x-mail.text :muted="true">{{ $lead }}</x-mail.text>
    <x-mail.code :code="$code" :expires="$expiresText ?? '10 dakika geçerli'" />
    <x-mail.text :muted="true" :small="true">Kodu açtığın sayfadaki kutuya yaz. Süre dolarsa yeni bir kod isteyebilirsin.</x-mail.text>
@endsection
