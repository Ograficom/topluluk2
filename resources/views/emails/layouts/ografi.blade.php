{{--
    OgraFi e-posta ana şablonu.
    Renkler sitenin tasarım değişkenlerinden alınmıştır (redesign.css):
    sayfa #F2F2F2, kart #FFFFFF, üst bant #D9F0FF, mürekkep #000000, soluk #595959,
    çip #F2F2F2, çizgi #E5E5E5, vurgu #0B5DD7, yeşil #30B03D, kırmızı #D93A3A.
    Koyu tema destekleyen istemcilerde (Apple Mail, iOS, bazı Outlook sürümleri) sitenin koyu paleti kullanılır.

    Kullanım:
        @extends('emails.layouts.ografi')
        @section('title', 'E-posta başlığı')
        @section('preheader', 'Gelen kutusunda görünen kısa önizleme metni')
        @section('content') ... @endsection
        @section('footer_note', 'İsteğe bağlı alt bilgi notu')

    Bileşenler: <x-mail.heading>, <x-mail.text>, <x-mail.button>, <x-mail.panel>, <x-mail.panel-row>,
    <x-mail.divider>, <x-mail.badge>, <x-mail.link-fallback>, <x-mail.code>, <x-mail.notice>
    Bölümler: title, preheader, eyebrow, content, footer_note, footer_links
--}}
@php
    $mailSettings = \App\Models\SiteSetting::current();
    $mailBrand = $brandName ?? $siteName ?? (filled($mailSettings?->brand_name) ? $mailSettings->brand_name : 'OgraFi');
    $mailLogo = $logoUrl ?? (filled($mailSettings?->brandLogoUrl()) ? url($mailSettings->brandLogoUrl()) : url('/assets/img/meta/pwa-icon-192.png'));
    $mailHome = url('/');
@endphp
<!DOCTYPE html>
<html lang="tr" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>@yield('title', $mailBrand)</title>
    <!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; }
        a { color: #0B5DD7; }
        .og-btn:hover { background: #0A4FB8 !important; }
        @media screen and (max-width: 600px) {
            .og-shell { padding: 0 0 24px !important; }
            .og-pad { padding-left: 16px !important; padding-right: 16px !important; }
            .og-card { border-radius: 22px !important; }
            .og-band-top { border-radius: 21px 21px 0 0 !important; }
            .og-h1 { font-size: 23px !important; line-height: 30px !important; }
            .og-btn-cell, .og-btn { display: block !important; width: 100% !important; box-sizing: border-box; text-align: center !important; }
        }
        @media (prefers-color-scheme: dark) {
            .og-page, .og-shell { background: #161617 !important; }
            .og-card { background: #232324 !important; border-color: #333333 !important; }
            .og-band { background: #26282B !important; }
            .og-ink, .og-h1, .og-brand { color: #C9CCCF !important; }
            .og-muted { color: #969C9D !important; }
            .og-chip { background: #333333 !important; border-color: #333333 !important; }
            .og-line { border-color: #333333 !important; background: #333333 !important; }
            .og-btn-cell, .og-btn { background: #418AF4 !important; }
            .og-link { color: #418AF4 !important; }
        }
        [data-ogsc] .og-page, [data-ogsc] .og-shell { background: #161617 !important; }
        [data-ogsc] .og-card { background: #232324 !important; }
        [data-ogsc] .og-band { background: #26282B !important; }
        [data-ogsc] .og-ink, [data-ogsc] .og-h1, [data-ogsc] .og-brand { color: #C9CCCF !important; }
        [data-ogsc] .og-muted { color: #969C9D !important; }
    </style>
</head>
<body class="og-page" style="margin:0;padding:0;width:100%;background:#F2F2F2;font-family:Roboto,system-ui,-apple-system,'Segoe UI',Arial,sans-serif;color:#000000;">
    {{-- Gelen kutusu önizleme metni --}}
    <div style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#F2F2F2;mso-hide:all;">@yield('preheader')&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="og-page" style="background:#F2F2F2;">
        <tr>
            <td align="center" class="og-shell" style="padding:32px 16px 40px;background:#F2F2F2;">
                <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">
                    {{-- Kart --}}
                    <tr>
                        <td class="og-card" style="background:#FFFFFF;border:1px solid #E5E5E5;border-radius:28px;overflow:hidden;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                {{-- Sitenin açık mavi üst bandı ve logo --}}
                                <tr>
                                    <td class="og-band og-pad og-band-top" style="background:#D9F0FF;padding:20px 36px;border-radius:27px 27px 0 0;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td valign="middle">
                                                    <a href="{{ $mailHome }}" style="text-decoration:none;">
                                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                                            <tr>
                                                                <td valign="middle" style="padding-right:10px;">
                                                                    <img src="{{ $mailLogo }}" alt="" width="36" height="36" style="display:block;width:36px;height:36px;border-radius:10px;object-fit:contain;">
                                                                </td>
                                                                <td valign="middle" class="og-brand" style="font-size:21px;line-height:28px;font-weight:700;letter-spacing:-.4px;color:#000000;">{{ $mailBrand }}</td>
                                                            </tr>
                                                        </table>
                                                    </a>
                                                </td>
                                                @hasSection('eyebrow')
                                                    <td valign="middle" align="right" class="og-muted" style="font-size:13px;line-height:18px;font-weight:500;color:#595959;">@yield('eyebrow')</td>
                                                @endif
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                {{-- İçerik --}}
                                <tr>
                                    <td class="og-pad og-ink" style="padding:32px 36px 36px;font-size:15px;line-height:24px;color:#000000;">
                                        @yield('content')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    {{-- Alt bilgi --}}
                    <tr>
                        <td align="center" class="og-muted" style="padding:24px 20px 0;font-size:12px;line-height:19px;color:#595959;">
                            @hasSection('footer_note')
                                <p style="margin:0 0 10px;">@yield('footer_note')</p>
                            @endif
                            <p style="margin:0 0 6px;font-weight:500;">{{ $mailBrand }} · Topluluğun buluşma noktası</p>
                            @hasSection('footer_links')
                            <p style="margin:0;">@yield('footer_links')</p>
                            @else
                            <p style="margin:0;">
                                <a href="{{ $mailHome }}" class="og-link" style="color:#0B5DD7;text-decoration:none;font-weight:500;">Siteyi ziyaret et</a>
                                <span style="color:#ADADAD;">&nbsp;·&nbsp;</span>
                                <a href="{{ $settingsUrl ?? (\Illuminate\Support\Facades\Route::has('settings.section') ? route('settings.section', 'bildirimler') : url('/settings')) }}" class="og-link" style="color:#0B5DD7;text-decoration:none;font-weight:500;">Bildirim tercihleri</a>
                            </p>
                            @endif
                            <p style="margin:10px 0 0;color:#ADADAD;">© {{ now()->year }} {{ $mailBrand }}. Bu e-posta otomatik olarak gönderilmiştir.</p>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
