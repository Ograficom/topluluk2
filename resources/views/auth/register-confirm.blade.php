@extends('layouts.app')
@section('title', 'E-posta doğrulama')
@section('content')
    <form class="card card-body" action="{{ route('register.confirm.store') }}" method="POST">
        @csrf
        <h1>E-posta adresini doğrula</h1>
        <p>{{ $email }} adresine gönderilen 6 haneli kodu gir. Kod 10 dakika geçerlidir.</p>
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <input name="verification_code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="Doğrulama kodu" aria-label="Doğrulama kodu" required>
        <button class="btn btn-primary" type="submit">Doğrula ve hesap oluştur</button>
        <a href="{{ route('register') }}">Yeni kod iste veya e-postayı değiştir</a>
    </form>
@endsection
