@extends('layouts.app')

@section('title', 'Yeni şifre belirle')

@section('content')
    <section class="card card-body">
        <div class="modal-body signin">
            <h1 class="h2 text-center">Kodu gir</h1>
            <p class="text-center color-gray">{{ $maskedPhone }} numarasına WhatsApp ile gelen 6 haneli kodu ve yeni şifreni yaz.</p>
            @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif
            <form action="{{ route('password.whatsapp.reset') }}" method="POST">
                @csrf
                <div class="form-group"><input type="text" name="code" placeholder="6 haneli kod" autocomplete="one-time-code" inputmode="numeric" maxlength="12" required autofocus></div>
                <div class="form-group"><input type="password" name="password" placeholder="Yeni şifre (en az 12 karakter)" autocomplete="new-password" minlength="12" required></div>
                <div class="form-group"><input type="password" name="password_confirmation" placeholder="Yeni şifreyi tekrar gir" autocomplete="new-password" minlength="12" required></div>
                <button class="btn btn-primary btn-lg btn-full" type="submit">Şifreyi güncelle</button>
            </form>
        </div>
    </section>
@endsection
