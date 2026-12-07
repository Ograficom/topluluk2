<div hidden aria-hidden="true">
    <input type="text" name="company_website" value="" tabindex="-1" autocomplete="off">
</div>
@if (filled(config('services.turnstile.site_key')))
    <div style="display:flex;justify-content:center;max-width:100%;margin:12px 0">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="signup" data-theme="auto" data-size="flexible" style="max-width:100%;width:100%"></div>
    </div>
    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
