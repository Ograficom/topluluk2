{{-- Sitenin "mavi b" düğmesi: hap biçimli, vurgu renginde. variant: primary | secondary | danger; align: left | center --}}
@props(['url', 'variant' => 'primary', 'align' => 'left'])
@php
    [$bg, $fg, $border] = match ($variant) {
        'secondary' => ['#F2F2F2', '#000000', '#F2F2F2'],
        'danger' => ['#D93A3A', '#FFFFFF', '#D93A3A'],
        default => ['#0B5DD7', '#FFFFFF', '#0B5DD7'],
    };
    $cls = $variant === 'primary' ? 'og-btn' : ($variant === 'secondary' ? 'og-chip og-ink' : '');
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="{{ $align }}" style="margin:8px 0 24px;{{ $align === 'center' ? 'margin-left:auto;margin-right:auto;' : '' }}">
    <tr>
        <td class="og-btn-cell {{ $variant === 'primary' ? '' : $cls }}" align="center" bgcolor="{{ $bg }}" style="border-radius:42px;background:{{ $bg }};">
            <!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" href="{{ $url }}" style="height:46px;v-text-anchor:middle;width:240px;" arcsize="50%" fillcolor="{{ $bg }}" stroke="f"><center style="color:{{ $fg }};font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">{{ trim(strip_tags($slot)) }}</center></v:roundrect><![endif]-->
            <!--[if !mso]><!-->
            <a href="{{ $url }}" target="_blank" class="{{ $cls }}" style="display:inline-block;padding:13px 26px;border:1px solid {{ $border }};border-radius:42px;background:{{ $bg }};color:{{ $fg }};font-size:16px;line-height:18px;font-weight:500;text-decoration:none;">{{ $slot }}</a>
            <!--<![endif]-->
        </td>
    </tr>
</table>
<div style="clear:both;line-height:0;font-size:0;">&nbsp;</div>
