{{-- Şifre alanı; göster / gizle düğmesi sitenin kendi betiğiyle (app.js, .view-pass-btn[data-pass-btn]). --}}
<label class="girdi view-pass">
    <x-redesign.icon name="lock-keyhole" />
    <input type="password" name="{{ $name }}" @isset($id) id="{{ $id }}" @endisset data-pass-form="{{ $key }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="{{ $autocomplete ?? 'current-password' }}" @isset($minlength) minlength="{{ $minlength }}" @endisset required>
    <button type="button" class="idug view-pass-btn" data-pass-btn="{{ $key }}" aria-label="Şifreyi göster" title="Şifreyi göster" aria-pressed="false" style="width:30px;height:30px;margin-right:-8px">
        <x-redesign.icon name="eye" class="goz-kapali" /><x-redesign.icon name="eye-off" class="goz-acik" />
    </button>
</label>
