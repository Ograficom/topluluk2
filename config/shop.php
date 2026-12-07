<?php

return [
    'enabled' => (bool) env('OGRAFI_SHOP_ENABLED', false),
    'categories' => [
        'teknoloji' => ['Teknoloji', 'headphones'],
        'giyim' => ['Giyim', 'shopping-bag'],
        'aksesuar' => ['Aksesuar', 'gift'],
        'kitap' => ['Kitap ve kırtasiye', 'book-open'],
    ],
    // Preview only: do not present example items as available inventory.
    'products' => [
        'kablosuz-kulaklik' => ['name' => 'Kablosuz kulaklık', 'category' => 'teknoloji', 'icon' => 'headphones', 'description' => 'Günlük kullanım için kablosuz kulaklık kategorisinden örnek bir ürün.'],
        'gunluk-giyim' => ['name' => 'Günlük giyim', 'category' => 'giyim', 'icon' => 'shopping-bag', 'description' => 'Günlük giyim koleksiyonunun örnek ürün kartı.'],
        'hediye-koleksiyonu' => ['name' => 'Hediye koleksiyonu', 'category' => 'aksesuar', 'icon' => 'gift', 'description' => 'Sevdiklerinize yönelik hediye seçeneklerinin ön izlemesi.'],
        'masaustu-aksesuarlari' => ['name' => 'Masaüstü aksesuarları', 'category' => 'teknoloji', 'icon' => 'monitor', 'description' => 'Çalışma alanına yönelik aksesuar koleksiyonundan bir örnek.'],
        'defter-ve-kirtasiye' => ['name' => 'Defter ve kırtasiye', 'category' => 'kitap', 'icon' => 'notebook-pen', 'description' => 'Not alma ve günlük yazı ihtiyaçlarına yönelik kırtasiye koleksiyonunun ön izlemesi.'],
        'kitap-koleksiyonu' => ['name' => 'Kitap koleksiyonu', 'category' => 'kitap', 'icon' => 'book-open', 'description' => 'Okuma ve keşif odaklı kitap koleksiyonunun örnek ürün kartı.'],
    ],
];
