{{--
    Tek kullanımlık doğrulama kodu e-postası (kayıt, iletişim formu vb.).
    Değişkenler: $code, $heading, $lead, $eyebrow?, $expiresText?, $brandName?
--}}
@php $heroImage = 'kod.png'; @endphp
@extends('emails.layouts.ografi-kapak')

@section('title', $heading)
@section('preheader', 'Kodun: '.$code.' · '.($expiresText ?? '10 dakika geçerli'))
@section('eyebrow', $eyebrow ?? 'Doğrulama kodu')
@section('footer_note', 'Bu isteği sen yapmadıysan e-postayı yok sayabilirsin. Kodu kimseyle paylaşma; OgraFi ekibi kodunu asla sormaz.')
@section('hero_title', $heading)
@section('hero_text', $lead)

@section('content')
    <x-mail.code :code="$code" :expires="$expiresText ?? '10 dakika geçerli'" />
    <x-mail.text :muted="true" :small="true">Kodu açtığın sayfadaki kutuya yaz. Süre dolarsa yeni bir kod isteyebilirsin.</x-mail.text>
@endsection
