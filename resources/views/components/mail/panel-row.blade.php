@props(['label', 'last' => false])
<tr>
    <td class="og-line" style="padding:10px 0;{{ $last ? '' : 'border-bottom:1px solid #E5E5E5;' }}">
        <div class="og-muted" style="font-size:12px;line-height:16px;font-weight:500;color:#595959;">{{ $label }}</div>
        <div class="og-ink" style="padding-top:3px;font-size:15px;line-height:22px;font-weight:500;color:#000000;">{{ $slot }}</div>
    </td>
</tr>
