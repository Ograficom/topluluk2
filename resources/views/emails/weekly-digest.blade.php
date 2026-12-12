<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $siteName }} haftalık özet</title>
</head>
<body style="margin:0;padding:0;background:#f3f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;color:#172033;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f3f6fb;padding:36px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:620px;">
                    <tr>
                        <td align="center" style="padding:0 0 22px;">
                            <a href="{{ url('/') }}" style="display:inline-block;text-decoration:none;">
                                <img src="{{ $logoUrl }}" alt="{{ $siteName }}" width="58" height="58" style="display:block;width:58px;height:58px;object-fit:contain;border:0;outline:none;text-decoration:none;margin:0 auto;">
                            </a>
                            <div style="padding-top:9px;font-size:21px;font-weight:800;letter-spacing:-.5px;color:#172033;">{{ $siteName }}</div>
                            <div style="padding-top:5px;font-size:12px;letter-spacing:1.6px;text-transform:uppercase;color:#8290a5;">Haftalık özet · {{ $weekLabel }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#fff;border:1px solid #e5eaf2;border-radius:18px;overflow:hidden;">
                                <tr>
                                    <td style="height:5px;background:linear-gradient(90deg,#2563eb,#60a5fa);font-size:0;line-height:0;">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td style="padding:34px 36px 8px;">
                                        <div style="font-size:12px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase;color:#2563eb;">{{ $personal ? 'Senin için seçtiklerimiz' : 'Haftanın öne çıkanları' }}</div>
                                        <h1 style="margin:10px 0 8px;font-size:25px;line-height:1.25;letter-spacing:-.6px;color:#172033;">Merhaba {{ $recipientName }}!</h1>
                                        <p style="margin:0;font-size:15px;line-height:1.7;color:#64748b;">
                                            @if ($personal)
                                                Takip ettiğin yazarlar, abone olduğun kanallar ve etiketlerden bu haftanın en çok ilgi gören yazıları:
                                            @else
                                                Bu hafta OgraFi'de en çok ilgi gören yazılar. Yazarları, kanalları ve etiketleri takip ettikçe bu liste sana göre şekillenir.
                                            @endif
                                        </p>
                                    </td>
                                </tr>
                                @foreach ($posts as $post)
                                    @php
                                        $cover = $post->socialPreviewImageUrl();
                                        $excerpt = \Illuminate\Support\Str::limit(trim(strip_tags((string) $post->excerpt)), 160);
                                    @endphp
                                    <tr>
                                        <td style="padding:18px 36px 0;">
                                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e9eef6;border-radius:14px;background:#f7f9fd;">
                                                @if ($cover && ! $post->is_adult)
                                                    <tr>
                                                        <td style="padding:0;">
                                                            <a href="{{ route('posts.show', $post) }}" style="display:block;text-decoration:none;">
                                                                <img src="{{ $cover }}" alt="" width="546" style="display:block;width:100%;max-width:546px;height:auto;max-height:260px;object-fit:cover;border:0;border-radius:14px 14px 0 0;">
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <td style="padding:16px 18px 16px;">
                                                        <div style="font-size:12px;color:#94a3b8;">
                                                            {{ $post->user?->displayName() ?? 'OgraFi yazarı' }}@if ($post->channel) · {{ $post->channel->name }}@endif
                                                        </div>
                                                        <a href="{{ route('posts.show', $post) }}" style="display:block;padding-top:6px;font-size:18px;line-height:1.35;font-weight:700;color:#172033;text-decoration:none;">{{ $post->title }}</a>
                                                        @if ($excerpt !== '')
                                                            <p style="margin:6px 0 0;font-size:14px;line-height:1.6;color:#475569;">{{ $excerpt }}</p>
                                                        @endif
                                                        <div style="padding-top:10px;font-size:12px;color:#94a3b8;">
                                                            {{ number_format((int) $post->views, 0, ',', '.') }} görüntülenme · {{ number_format((int) $post->comments_count, 0, ',', '.') }} yorum
                                                            @if ($minutes = \App\Support\ReadingTime::minutes($post)) · {{ $minutes }} dk okuma @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td align="center" style="padding:28px 36px 32px;">
                                        <a href="{{ url('/') }}" style="display:inline-block;padding:14px 27px;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none;font-size:14px;font-weight:700;box-shadow:0 5px 12px rgba(37,99,235,.18);">Daha fazlası için OgraFi'ye git <span style="padding-left:6px;">&#8594;</span></a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:22px 18px 0;font-size:12px;line-height:1.7;color:#94a3b8;">
                            <strong style="color:#64748b;">{{ $siteName }}</strong><br>
                            Bu e-postayı, Ayarlar &gt; Bildirimler'de haftalık özeti açtığın için alıyorsun.<br>
                            <a href="{{ $unsubscribeUrl }}" style="color:#64748b;text-decoration:underline;">Haftalık özetten ayrıl</a>
                            &nbsp;·&nbsp;
                            <a href="{{ $settingsUrl }}" style="color:#64748b;text-decoration:underline;">Bildirim ayarları</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
