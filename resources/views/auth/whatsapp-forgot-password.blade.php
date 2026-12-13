@extends('layouts.app')

@section('title', 'WhatsApp ile şifre sıfırlama')

@section('content')
    <section class="card card-body">
        <div class="modal-body signin">
            <h1 class="h2 text-center">WhatsApp ile sıfırla</h1>
            <p class="text-center color-gray">Hesabında doğruladığın cep telefonuna WhatsApp ile 6 haneli kod gönderelim.</p>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif
            <form action="{{ route('password.whatsapp.send') }}" method="POST">
                @csrf
                <div class="form-group"><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="0532 123 45 67" autocomplete="tel" inputmode="tel" maxlength="25" required autofocus></div>
                <button class="btn btn-primary btn-lg btn-full" type="submit">WhatsApp ile kod gönder</button>
            </form>
            <p class="small color-gray text-center mt-3"><a class="link" href="{{ route('password.request') }}">E-posta ile sıfırla</a></p>
        </div>
    </section>
@endsection
