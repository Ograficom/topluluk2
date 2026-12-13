<?php

return [
    // http:// ve www. isteklerini APP_URL'deki tek adrese 301 ile yönlendir (yalnız üretimde).
    'canonical_redirect' => (bool) env('SEO_CANONICAL_REDIRECT', true),
    // Testler için: üretim dışı ortamda da yönlendirmeyi çalıştır.
    'canonical_redirect_any_env' => false,

    // Bir etiket sayfasının indekslenmesi ve site haritasına girmesi için gereken en az yayında yazı sayısı.
    'tag_min_posts' => (int) env('SEO_TAG_MIN_POSTS', 2),

    // Ana sayfa varsayılanları (Yönetim > Site ayarları > Ana sayfa SEO alanları boşsa kullanılır).
    'home_title' => 'Ografi | Bilgi, Fikir ve Topluluk Platformu',
    'home_description' => 'Ografi’de Türk tarihi, bilim, teknoloji, gezi ve güncel konularda yazılar keşfedin; topluluklara katılın, fikirlerinizi paylaşın ve yeni insanlarla etkileşime geçin.',

    // Kanal sayfasında gösterilecek sabit alt konular (etiket adları). Yalnız sitede gerçekten var olan
    // ve yayında yazısı bulunan etiketler bağlantı olarak çıkar; olmayanlar sessizce atlanır.
    'channel_topics' => [
        'turk-tarihi' => ['İlk Türk Devletleri', 'Avrupa Hunları', 'Türk Mitolojisi', 'Türk Kültürü', 'Osmanlı Tarihi'],
    ],
];
