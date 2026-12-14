{{--
    Site bildirimi e-postası (App\Notifications\SiteActivityNotification). Her bildirim türü kendi
    başlığı, simgesi, açıklaması, düğmesi ve alt notuyla OgraFi şablonunda gösterilir.
--}}
@php
    $kinds = [
        'replies' => [
            'eyebrow' => 'Yanıtlar', 'icon' => '💬', 'tone' => 'accent',
            'lead' => 'Yazına yorum ya da yorumuna yanıt geldi. Sohbete katılmak için bir göz atabilirsin.',
            'action' => 'Yanıtı görüntüle', 'row' => 'Yanıt',
            'why' => 'yanıt bildirimlerini',
        ],
        'mentions' => [
            'eyebrow' => 'Bahsedilmeler', 'icon' => '@', 'tone' => 'accent',
            'lead' => 'Biri bir yazıda ya da yorumda senden bahsetti.',
            'action' => 'Bahsedilen yeri aç', 'row' => 'Bahsedilme',
            'why' => 'bahsedilme bildirimlerini',
        ],
        'likes' => [
            'eyebrow' => 'Tepkiler', 'icon' => '❤️', 'tone' => 'red',
            'lead' => 'Paylaşımın topluluktan ilgi görüyor.',
            'action' => 'Tepkileri gör', 'row' => 'Tepki',
            'why' => 'tepki bildirimlerini',
        ],
        'followers' => [
            'eyebrow' => 'Yeni takipçi', 'icon' => '👋', 'tone' => 'green',
            'lead' => 'Seni takip eden biri var. Yeni yazıların artık onun akışında da görünecek.',
            'action' => 'Profili görüntüle', 'row' => 'Takip',
            'why' => 'yeni takipçi bildirimlerini',
        ],
        'posts' => [
            'eyebrow' => 'Yeni yazı', 'icon' => '📝', 'tone' => 'accent',
            'lead' => 'Takip ettiğin bir yazar ya da kanalda yeni bir yazı yayımlandı.',
            'action' => 'Yazıyı oku', 'row' => 'Yazı',
            'why' => 'yeni yazı bildirimlerini',
        ],
        'messages' => [
            'eyebrow' => 'Mesajlar', 'icon' => '✉️', 'tone' => 'accent',
            'lead' => 'Sana yeni bir özel mesaj geldi.',
            'action' => 'Mesajı aç', 'row' => 'Mesaj',
            'why' => 'mesaj bildirimlerini',
            'notice' => ['info', 'Gizliliğin için', 'Özel mesajlarının içeriği e-postada paylaşılmaz. Mesajı okumak için OgraFi’ye giriş yapman gerekir.'],
        ],
        'announcements' => [
            'eyebrow' => 'Duyuru', 'icon' => '📣', 'tone' => 'accent',
            'lead' => 'OgraFi ekibinden topluluğu ilgilendiren bir duyuru var.',
            'action' => 'Duyuruyu oku', 'row' => 'Duyuru',
            'why' => 'duyuru bildirimlerini',
        ],
        'security' => [
            'eyebrow' => 'Güvenlik', 'icon' => '🔒', 'tone' => 'red',
            'lead' => 'Hesabında güvenlikle ilgili bir değişiklik oldu.',
            'action' => 'Hesap güvenliğini kontrol et', 'row' => 'İşlem',
            'why' => 'güvenlik bildirimlerini',
            'notice' => ['danger', 'Bu işlemi sen yapmadıysan', 'Şifreni hemen değiştir, iki adımlı doğrulamayı aç ve tanımadığın oturumları kapat.'],
        ],
    ];
    $kind = $kinds[$category ?? ''] ?? [
        'eyebrow' => 'Yeni bildirim', 'icon' => '🔔', 'tone' => 'accent',
        'lead' => 'OgraFi hesabında yeni bir hareket var.',
        'action' => 'OgraFi’de görüntüle', 'row' => 'Etkinlik',
        'why' => 'bildirim tercihlerin',
    ];
    $chip = match ($kind['tone']) {
        'red' => ['#FDECEC', '#D93A3A'],
        'green' => ['#E6F4E8', '#30B03D'],
        default => ['#EAF3FF', '#0B5DD7'],
    };
    $isSecurity = ($category ?? null) === 'security';
    $headline = filled($notificationTitle ?? null) ? $notificationTitle : $kind['eyebrow'];
@endphp
@extends('emails.layouts.ografi')

@section('title', $headline.' — '.$siteName)
@section('preheader', $summary)
@section('eyebrow', $kind['eyebrow'])
@section('footer_note', 'Bu e-postayı Ayarlar › Bildirimler’de '.$kind['why'].' açtığın için aldın.')

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;">
        <tr>
            <td width="48" height="48" align="center" valign="middle" style="width:48px;height:48px;border-radius:24px;background:{{ $chip[0] }};color:{{ $chip[1] }};font-size:22px;line-height:48px;font-weight:700;">{{ $kind['icon'] }}</td>
        </tr>
    </table>

    <x-mail.heading>{{ $headline }}</x-mail.heading>
    <x-mail.text>Merhaba {{ $recipientName }},</x-mail.text>
    <x-mail.text :muted="true">{{ $kind['lead'] }}</x-mail.text>

    @if (! empty($kind['notice']) && $isSecurity)
        <x-mail.notice :tone="$kind['notice'][0]" :title="$kind['notice'][1]">{{ $kind['notice'][2] }}</x-mail.notice>
    @endif

    <x-mail.panel>
        @if (! $isSecurity && ($category ?? null) !== 'announcements')
            <x-mail.panel-row label="Kimden">{{ $senderName }}</x-mail.panel-row>
        @endif
        <x-mail.panel-row :label="$kind['row']">{{ $summary }}</x-mail.panel-row>
        <x-mail.panel-row label="Tarih ve saat" :last="true">{{ $sentAt }}</x-mail.panel-row>
    </x-mail.panel>

    @if (! empty($kind['notice']) && ! $isSecurity)
        <x-mail.notice :tone="$kind['notice'][0]" :title="$kind['notice'][1]">{{ $kind['notice'][2] }}</x-mail.notice>
    @endif

    <x-mail.button :url="$target" :variant="$isSecurity ? 'danger' : 'primary'">{{ $kind['action'] }}</x-mail.button>

    @if ($isSecurity)
        <x-mail.text :muted="true" :small="true">Bu işlemi sen yaptıysan başka bir şey yapmana gerek yok. Güvenlik e-postaları hesabını korumak için gönderilir.</x-mail.text>
    @endif

    <x-mail.divider />
    <x-mail.link-fallback :url="$target" />
@endsection
