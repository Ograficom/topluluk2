@if ($errors->any())
    <div class="durum-m hata" role="alert" style="margin:16px 0 0"><x-redesign.icon name="circle-alert" /><div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div></div>
@endif
