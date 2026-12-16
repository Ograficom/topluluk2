{{-- Ayarların doğrulama hataları. "Kaydedildi" bildirimini düzenin kendisi gösterir (layouts/app, session status). --}}
@if ($errors->any())
    @foreach ($errors->all() as $error)<div class="durum-m hata" role="alert" data-ografi-toast-flash="error"><x-redesign.icon name="circle-alert" />{{ $error }}</div>@endforeach
@endif
