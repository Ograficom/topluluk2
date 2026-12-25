<?php

/*
| Yeni tasarım (2026-12, DTF düzeni).
|
| Yeni tasarımın sayfaları resources/views/redesign altında durur. Açıkken Laravel bir görünümü önce orada
| arar, orada yoksa eskisini kullanır; denetleyicilere ve eski görünümlere dokunulmaz.
|
| OGRAFI_REDESIGN=true   yeni tasarım varsayılandır.
| OGRAFI_REDESIGN=false  eski tasarım varsayılandır. Geri almak için bu yeter.
| OGRAFI_REDESIGN_PREVIEW=true  ?tasarim=yeni ile bir tarayıcı yeni tasarımı, ?tasarim=eski ile eskisini görür
|                               (çerez "ografi_tasarim", bir yıl). Yayına almadan önce canlı veriyle bakmak için.
*/

return [
    'enabled' => (bool) env('OGRAFI_REDESIGN', true),
    'preview' => (bool) env('OGRAFI_REDESIGN_PREVIEW', true),
    'cookie' => 'ografi_tasarim',
    'query' => 'tasarim',
    'path' => resource_path('views/redesign'),

    /*
    | Tepkiler (beğeni yerine emoji). Kişi başına bir tepki; 👎 "beğenmeme" (dislike) sayılır, ötekiler beğeni (like).
    | Eski beğeniler ❤️, eski beğenmemeler 👎 olarak görünür. Seçicideki gruplar bu sırayla gösterilir.
    */
    'reactions' => [
        'dislike' => ['👎'],
        'like_default' => '❤️',
        'dislike_default' => '👎',
        'groups' => [
            'Popüler' => ['❤️', '😂', '🔥', '👍', '😮', '🤔', '😢', '👀', '😎', '😐', '😡', '🍿', '👏', '🎉'],
            'Yüzler' => ['😀', '😄', '😁', '😅', '🤣', '😊', '😇', '🙂', '😉', '😍', '🥰', '😘', '😋', '😜', '🤪', '🤨', '🧐', '🤓', '😏', '😒', '😔', '😟', '🙁', '😣', '😫', '😤', '😭', '😱'],
            'Eller' => ['👍', '👎', '👏', '🙌', '🙏', '💪', '🤝', '✌️', '🤞', '👌', '🤙', '👋', '✍️', '🫡'],
            'Hayvanlar' => ['🐱', '😺', '😹', '😻', '😼', '🙀', '😿', '🐶', '🦊', '🐻', '🐼', '🐸', '🦁', '🐵'],
            'Kutlama' => ['🎉', '🎊', '🥳', '🎂', '🏆', '🥇', '⭐', '✨', '💯', '💥', '🚀', '💎', '🎁', '🎈'],
        ],
    ],

    /*
    | Görünüş (Ayarlar > Tasarım). Tema herkes için; vurgu renkleri Pro aboneler için ("özel temalar").
    | Her rengin açık ve koyu temadaki değeri; "mavi" tasarımın kendi rengi, seçilmemiş sayılır. Koyu değerler tasarımın kendi
    | mavisi kadar okunur: düğmede beyaz yazıyla en az 3,4:1, koyu kartta yazı olarak en az 3,8:1.
    */
    'accents' => [
        'mavi' => ['name' => 'Mavi', 'light' => '#0B5DD7', 'dark' => '#418AF4'],
        'mor' => ['name' => 'Mor', 'light' => '#6D3FD6', 'dark' => '#8B63F0'],
        'yesil' => ['name' => 'Yeşil', 'light' => '#1E8A4C', 'dark' => '#2E9E5C'],
        'turuncu' => ['name' => 'Turuncu', 'light' => '#C2541A', 'dark' => '#DD6A2C'],
        'pembe' => ['name' => 'Pembe', 'light' => '#C2337A', 'dark' => '#DE4C93'],
        'grafit' => ['name' => 'Grafit', 'light' => '#3A4250', 'dark' => '#7A8698'],
    ],

    /*
    | Pro abonelik (Ayarlar > Pro abonelik). Ödeme şimdilik havale/EFT ile: kullanıcı bir ödeme kodu alır, açıklamaya
    | yazar; yönetici panelinde (Pro abonelikler) onaylanınca süre başlar. Kartla ödeme bir ödeme kuruluşu (iyzico,
    | PayTR...) seçilince eklenir; o zamana kadar "yakında" görünür.
    */
    'pro' => [
        'prices' => [
            'monthly' => (float) env('OGRAFI_PRO_AYLIK', 49),
            'yearly' => (float) env('OGRAFI_PRO_YILLIK', 490),
        ],
        'bank' => [
            'name' => env('OGRAFI_PRO_HESAP_SAHIBI'),
            // Alıcı adının yanında gösterilir. Hesap bilgileri depoya yazılmaz, sunucudaki .env dosyasında durur.
            'type' => env('OGRAFI_PRO_HESAP_TURU', 'Ticari hesap'),
            'bank' => env('OGRAFI_PRO_BANKA'),
            'iban' => env('OGRAFI_PRO_IBAN'),
        ],
        'card_enabled' => false,
    ],

    /*
    | Sol sütundaki "Hizmetler" bölümü (dtf'nin "Servisler"i). Her bağlantı rotasıyla açılır; rotası henüz yoksa bağlantı
    | yalnız yöneticiye, "Yakında" notuyla görünür (sayfa eklenince herkese açılır). "alt" adın altındaki yeşil satırdır.
    | Simge adları Lucide'den (app/Support/RedesignIcons.php).
    */
    'services' => [
        ['name' => 'Santral', 'route' => 'santral', 'path' => '/santral', 'icon' => 'radio-tower', 'note' => null],
        ['name' => 'Shop', 'route' => 'shop', 'path' => '/shop', 'icon' => 'shopping-bag', 'note' => 'Açılışa Özel %10 indirim'],
        ['name' => 'PRO', 'route' => 'pro.index', 'path' => '/pro', 'icon' => 'crown', 'note' => null],
    ],

    /*
    | Uygulama: sol sütunun altındaki QR kod /uygulama adresine gider; iPhone ve iPad App Store'a, ötekiler Google Play'e
    | yönlenir. Mağaza düğmeleri de bu adresleri kullanır (eski düzendeki mağaza düğmeleriyle aynı adresler).
    */
    'app' => [
        'android' => env('OGRAFI_APP_ANDROID', 'https://play.google.com/store/apps/details?id=com.ografi.twa'),
        'ios' => env('OGRAFI_APP_IOS', 'https://www.apple.com/app-store/'),
    ],
];
