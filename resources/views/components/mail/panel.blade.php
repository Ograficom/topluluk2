{{-- Sitenin "çip" kutusu: açık gri zemin, yuvarlak köşe. İçine <x-mail.panel-row> ya da serbest metin konur. --}}
@props(['title' => null])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="og-chip" style="margin:4px 0 24px;background:#F2F2F2;border:1px solid #F2F2F2;border-radius:18px;">
    @if ($title)
        <tr><td class="og-ink" style="padding:16px 20px 0;font-size:15px;line-height:20px;font-weight:700;color:#000000;">{{ $title }}</td></tr>
    @endif
    <tr><td style="padding:8px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">{{ $slot }}</table>
    </td></tr>
</table>
