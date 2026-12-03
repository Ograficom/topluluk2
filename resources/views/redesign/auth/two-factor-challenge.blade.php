@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'İki faktörlü doğrulama')

@section('content')
    <section class="kart giris-k">
        <div class="ikon-b"><x-redesign.icon name="shield-check" /></div>
        <h1>İki faktörlü doğrulama</h1>
        <p class="alt-y">Doğrulama uygulamandaki 6 haneli kodu ya da kurtarma kodlarından birini gir.</p>
        @include('auth._errors')
        <form action="{{ route('two-factor.challenge.verify') }}" method="POST" style="margin-top:20px">
            @csrf
            <label class="girdi"><x-redesign.icon name="key-round" /><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" placeholder="Doğrulama kodu" aria-label="Doğrulama kodu" required autofocus style="letter-spacing:.12em"></label>
            <div class="dug-sira" style="margin-top:16px"><button type="submit" class="mavi b tam">Doğrula ve giriş yap</button></div>
        </form>
        <div class="dip"><a href="{{ route('login') }}">Giriş sayfasına dön</a></div>
    </section>
@endsection
