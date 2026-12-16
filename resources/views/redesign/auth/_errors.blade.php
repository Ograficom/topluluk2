@if ($errors->any())
    @foreach ($errors->all() as $error)<div class="durum-m hata" role="alert" data-ografi-toast-flash="error" style="margin:16px 0 0"><x-redesign.icon name="circle-alert" />{{ $error }}</div>@endforeach
@endif
