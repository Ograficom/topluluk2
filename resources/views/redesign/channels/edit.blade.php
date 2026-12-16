@extends('layouts.app')

{{--
    Kanalı düzenle (yeni tasarım; yalnız yönetici, ChannelController@edit ve @update, PATCH). Alan adları, sınırlar, görsel
    önizlemesi ve "Mevcut görseli kaldır" eski sayfadaki gibi; adres boş kalırsa denetleyici kanal adından üretir.
--}}

@php
    $r6AdresOnEki = preg_replace('#^https?://#', '', rtrim(route('channels.index'), '/')).'/';
@endphp

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Kanalı düzenle')

@section('content')
    @if ($errors->any())
        @foreach ($errors->all() as $error)<div class="durum-m hata r6f-hatalar" role="alert" data-ografi-toast-flash="error"><x-redesign.icon name="circle-alert" />{{ $error }}</div>@endforeach
    @endif

    <section class="kart bolum-k r6f-form">
        <a class="geri-l" href="{{ route('channels.show', $channel) }}"><x-redesign.icon name="arrow-left" />Kanala dön</a>
        <h1>Kanalı düzenle</h1>
        <p class="acik">Kanal bilgilerini ve profil görselini buradan güncelleyebilirsin.</p>

        <form action="{{ route('channels.update', $channel) }}" method="POST" enctype="multipart/form-data" data-r6f-kanal>
            @csrf
            @method('PATCH')

            <div class="alan">
                <label class="et" for="channel-name">Kanal adı</label>
                <label @class(['girdi', 'hata' => $errors->has('name')])>
                    <input id="channel-name" type="text" name="name" value="{{ old('name', $channel->name) }}" maxlength="255" placeholder="Örneğin: Bilim" required @error('name') aria-invalid="true" aria-describedby="channel-name-hata" @enderror>
                </label>
                @error('name')<p class="hata-m" id="channel-name-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="channel-slug">URL adresi<small>isteğe bağlı</small></label>
                <label @class(['girdi', 'hata' => $errors->has('slug')])>
                    <span class="on-ek" title="{{ $r6AdresOnEki }}">{{ $r6AdresOnEki }}</span>
                    <input id="channel-slug" type="text" name="slug" value="{{ old('slug', $channel->slug) }}" maxlength="255" placeholder="Otomatik oluşturulur" spellcheck="false" autocapitalize="off" aria-describedby="channel-slug-ipucu @error('slug') channel-slug-hata @enderror" @error('slug') aria-invalid="true" @enderror>
                </label>
                @error('slug')<p class="hata-m" id="channel-slug-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                <p class="ipucu" id="channel-slug-ipucu">Boş bırakırsan kanal adından oluşturulur.</p>
            </div>

            <div class="alan">
                <div class="et">Kanal profil resmi</div>
                <div class="dosya">
                    <span class="onizleme yuvarlak-o" id="channel-image-preview" data-r6f-onizleme>
                        @if ($channel->image_path)
                            <img src="{{ asset('storage/'.$channel->image_path) }}" alt="{{ $channel->name }}" id="channel-image-preview-img">
                        @else
                            <x-redesign.icon name="image-plus" />
                        @endif
                    </span>
                    <div class="bilgi">
                        <b>Profil görseli</b>
                        <span>JPG, PNG veya WebP · En fazla 5 MB</span>
                        <div class="secs">
                            <label class="gri"><x-redesign.icon name="upload" />Görsel seç<input id="channel-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-r6f-dosya @error('image') aria-invalid="true" aria-describedby="channel-image-hata" @enderror></label>
                            <span id="channel-image-filename" data-r6f-dosya-ad hidden>Henüz dosya seçilmedi</span>
                            @if ($channel->image_path)
                                <label class="onay"><input type="checkbox" name="remove_image" value="1" id="channel-remove-image" @checked(old('remove_image'))><i class="kutucuk"><x-redesign.icon name="check" /></i><span>Mevcut görseli kaldır</span></label>
                            @endif
                        </div>
                    </div>
                </div>
                @error('image')<p class="hata-m" id="channel-image-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                @error('remove_image')<p class="hata-m"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <div class="et">Kanal kapak fotoğrafı</div>
                <div class="dosya">
                    <span class="onizleme kapak-o" data-r6f-onizleme>
                        @if ($channel->cover_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($channel->cover_path) }}" alt="Kanal kapak fotoğrafı">
                        @else
                            <x-redesign.icon name="image-plus" />
                        @endif
                    </span>
                    <div class="bilgi">
                        <b>Kapak görseli</b>
                        <span>Önerilen: 1200 × 400 px · JPG, PNG, WebP · En fazla 5 MB</span>
                        <div class="secs">
                            <label class="gri"><x-redesign.icon name="upload" />Kapak seç<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-r6f-dosya></label>
                            <span data-r6f-dosya-ad hidden></span>
                            @if ($channel->cover_path)
                                <label class="onay"><input type="checkbox" name="remove_cover" value="1" @checked(old('remove_cover'))><i class="kutucuk"><x-redesign.icon name="check" /></i><span>Kapağı kaldır</span></label>
                            @endif
                        </div>
                    </div>
                </div>
                @error('cover')<p class="hata-m">{{ $message }}</p>@enderror
            </div>

            <div class="alan">
                <label class="et" for="channel-description">Açıklama</label>
                <textarea @class(['girdi', 'hata' => $errors->has('description')]) id="channel-description" name="description" rows="4" maxlength="2000" placeholder="Bu kanalda hangi içerikler paylaşılabilir?" aria-describedby="channel-description-ipucu @error('description') channel-description-hata @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $channel->description) }}</textarea>
                @error('description')<p class="hata-m" id="channel-description-hata"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
                <p class="ipucu" id="channel-description-ipucu">Kanal sayfasında ve kanal listesinde görünür.</p>
            </div>

            <div class="dug-sira">
                <a class="gri b" href="{{ route('channels.show', $channel) }}">Vazgeç</a>
                <button class="mavi b" type="submit">Değişiklikleri kaydet</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-r6f-kanal]');
            if (!form) return;

            // Profil görseli: seçilen dosyanın adı ve önizlemesi; yeni görsel seçilince "Mevcut görseli kaldır" kalkar
            form.querySelectorAll('[data-r6f-dosya]').forEach(input => input.addEventListener('change', () => {
                const box = input.closest('.dosya');
                const name = box?.querySelector('[data-r6f-dosya-ad]');
                const preview = box?.querySelector('[data-r6f-onizleme]');
                const file = input.files && input.files[0];
                if (!file) {
                    if (name) name.textContent = 'Henüz dosya seçilmedi';
                    return;
                }
                if (name) { name.textContent = file.name; name.hidden = false; name.hidden = false; }
                if (preview && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = event => {
                        const image = document.createElement('img');
                        image.src = event.target.result;
                        image.alt = 'Yeni kanal profil görseli önizlemesi';
                        preview.replaceChildren(image);
                    };
                    reader.readAsDataURL(file);
                }
                const remove = box?.querySelector('input[name="remove_image"], input[name="remove_cover"]');
                if (remove) remove.checked = false;
            }));
        })();
    </script>
@endpush
