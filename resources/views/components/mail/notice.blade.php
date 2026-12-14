{{-- Uyarı/bilgi şeridi. tone: info | warning | danger | success --}}
@props(['tone' => 'info', 'title' => null])
@php
    [$bg, $bar, $fg] = match ($tone) {
        'danger' => ['#FDECEC', '#D93A3A', '#8A1F1F'],
        'warning' => ['#FFF6E5', '#E59A0B', '#7A4E00'],
        'success' => ['#E6F4E8', '#30B03D', '#1D5E25'],
        default => ['#EAF3FF', '#0B5DD7', '#0A3F8F'],
    };
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 22px;background:{{ $bg }};border-radius:14px;">
    <tr>
        <td width="4" style="width:4px;background:{{ $bar }};border-radius:14px 0 0 14px;font-size:0;line-height:0;">&nbsp;</td>
        <td style="padding:14px 18px;font-size:14px;line-height:21px;color:{{ $fg }};">
            @if ($title)<strong style="display:block;padding-bottom:2px;">{{ $title }}</strong>@endif
            {{ $slot }}
        </td>
    </tr>
</table>
