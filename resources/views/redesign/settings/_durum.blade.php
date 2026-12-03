{{-- Ayarların doğrulama hataları. "Kaydedildi" bildirimini düzenin kendisi gösterir (layouts/app, session status). --}}
@if ($errors->any())
    <div class="durum-m hata" role="alert"><x-redesign.icon name="circle-alert" /><div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div></div>
@endif
