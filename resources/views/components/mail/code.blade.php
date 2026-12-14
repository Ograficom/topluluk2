{{-- Doğrulama kodu kutusu: büyük, aralıklı rakamlar; kolay kopyalama için tek satır. --}}
@props(['code', 'expires' => null])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="og-chip" style="margin:6px 0 20px;background:#F2F2F2;border:1px solid #F2F2F2;border-radius:18px;">
    <tr>
        <td align="center" style="padding:24px 16px 20px;">
            <div class="og-muted" style="font-size:13px;line-height:18px;font-weight:500;color:#595959;">Doğrulama kodun</div>
            <div class="og-ink" style="padding-top:8px;font-family:'Roboto Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:36px;line-height:44px;font-weight:700;letter-spacing:10px;color:#000000;">{{ $code }}</div>
            @if ($expires)
                <div style="padding-top:10px;"><span style="display:inline-block;padding:4px 12px;border-radius:20px;background:#EAF3FF;color:#0B5DD7;font-size:12px;line-height:16px;font-weight:500;">{{ $expires }}</span></div>
            @endif
        </td>
    </tr>
</table>
