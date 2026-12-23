{{-- E-posta adresi doğrulama bağlantısı (AppServiceProvider → VerifyEmail). --}}
@php $heroImage = 'dogrula.png'; @endphp
@extends('emails.layouts.ografi-kapak')

@section('title', $brandName.' | E-posta doğrulama')
@section('preheader', $brandName.' hesabını etkinleştirmek için e-posta adresini doğrula.')
@section('eyebrow', 'Hesap doğrulama')
@section('footer_note', 'Bu hesabı sen oluşturmadıysan e-postayı yok sayabilirsin; hesap doğrulanmaz.')
@section('hero_title', 'E-posta adresini doğrula')
@section('hero_text', $brandName.' topluluğuna hoş geldin! Üyeliğini tamamlamak ve hesabını güvence altına almak için e-posta adresini doğrula.')

@section('content')
    <x-mail.text>Merhaba{{ filled($user->name ?? null) ? ' '.$user->name : '' }},</x-mail.text>
    <x-mail.text :muted="true">Aşağıdaki düğmeye dokunman yeterli.</x-mail.text>
    <x-mail.button :url="$url">E-posta adresimi doğrula</x-mail.button>
    <x-mail.notice tone="info">Bu bağlantı güvenliğin için sınırlı bir süre geçerlidir.</x-mail.notice>
    <x-mail.divider />
    <x-mail.link-fallback :url="$url" />
@endsection
