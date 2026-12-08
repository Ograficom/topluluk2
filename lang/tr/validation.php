<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Turkish versions of the framework's default validator messages. The
    | ":Attribute" form starts a sentence with a capital letter, so the
    | attribute names below are written in lower case.
    |
    */

    'accepted' => ':Attribute kabul edilmelidir.',
    'accepted_if' => ':Attribute, :other :value olduğunda kabul edilmelidir.',
    'active_url' => ':Attribute geçerli bir bağlantı olmalıdır.',
    'after' => ':Attribute, :date tarihinden sonra olmalıdır.',
    'after_or_equal' => ':Attribute, :date ile aynı ya da daha ileri bir tarih olmalıdır.',
    'alpha' => ':Attribute yalnızca harf içerebilir.',
    'alpha_dash' => ':Attribute yalnızca harf, rakam, tire ve alt çizgi içerebilir.',
    'alpha_num' => ':Attribute yalnızca harf ve rakam içerebilir.',
    'any_of' => ':Attribute geçersiz.',
    'array' => ':Attribute bir liste olmalıdır.',
    'ascii' => ':Attribute yalnızca tek baytlık harf, rakam ve simgeler içerebilir.',
    'before' => ':Attribute, :date tarihinden önce olmalıdır.',
    'before_or_equal' => ':Attribute, :date ile aynı ya da daha önceki bir tarih olmalıdır.',
    'between' => [
        'array' => ':Attribute :min ile :max arasında öğe içermelidir.',
        'file' => ':Attribute :min ile :max kilobayt arasında olmalıdır.',
        'numeric' => ':Attribute :min ile :max arasında olmalıdır.',
        'string' => ':Attribute :min ile :max karakter arasında olmalıdır.',
    ],
    'boolean' => ':Attribute yalnızca doğru ya da yanlış olabilir.',
    'can' => ':Attribute izin verilmeyen bir değer içeriyor.',
    'confirmed' => ':Attribute tekrarı eşleşmiyor.',
    'contains' => ':Attribute gerekli bir değeri içermiyor.',
    'current_password' => 'Şifre yanlış.',
    'date' => ':Attribute geçerli bir tarih olmalıdır.',
    'date_equals' => ':Attribute, :date ile aynı tarih olmalıdır.',
    'date_format' => ':Attribute, :format biçiminde olmalıdır.',
    'decimal' => ':Attribute :decimal ondalık basamaklı olmalıdır.',
    'declined' => ':Attribute reddedilmelidir.',
    'declined_if' => ':Attribute, :other :value olduğunda reddedilmelidir.',
    'different' => ':Attribute ile :other birbirinden farklı olmalıdır.',
    'digits' => ':Attribute :digits haneli olmalıdır.',
    'digits_between' => ':Attribute :min ile :max hane arasında olmalıdır.',
    'dimensions' => ':Attribute için görsel boyutları geçersiz.',
    'distinct' => ':Attribute alanında yinelenen bir değer var.',
    'doesnt_contain' => ':Attribute şunlardan hiçbirini içermemelidir: :values.',
    'doesnt_end_with' => ':Attribute şunlardan biriyle bitmemelidir: :values.',
    'doesnt_start_with' => ':Attribute şunlardan biriyle başlamamalıdır: :values.',
    'email' => ':Attribute geçerli bir e-posta adresi olmalıdır.',
    'encoding' => ':Attribute, :encoding kodlamasında olmalıdır.',
    'ends_with' => ':Attribute şunlardan biriyle bitmelidir: :values.',
    'enum' => 'Seçilen :attribute geçersiz.',
    'exists' => 'Seçilen :attribute geçersiz.',
    'extensions' => ':Attribute şu uzantılardan birine sahip olmalıdır: :values.',
    'file' => ':Attribute bir dosya olmalıdır.',
    'filled' => ':Attribute alanı boş bırakılamaz.',
    'gt' => [
        'array' => ':Attribute :value öğeden fazla içermelidir.',
        'file' => ':Attribute :value kilobayttan büyük olmalıdır.',
        'numeric' => ':Attribute :value değerinden büyük olmalıdır.',
        'string' => ':Attribute :value karakterden uzun olmalıdır.',
    ],
    'gte' => [
        'array' => ':Attribute en az :value öğe içermelidir.',
        'file' => ':Attribute en az :value kilobayt olmalıdır.',
        'numeric' => ':Attribute :value ya da daha büyük olmalıdır.',
        'string' => ':Attribute en az :value karakter olmalıdır.',
    ],
    'hex_color' => ':Attribute geçerli bir onaltılık renk kodu olmalıdır.',
    'image' => ':Attribute bir görsel olmalıdır.',
    'in' => 'Seçilen :attribute geçersiz.',
    'in_array' => ':Attribute, :other içinde bulunmalıdır.',
    'in_array_keys' => ':Attribute şu anahtarlardan en az birini içermelidir: :values.',
    'integer' => ':Attribute bir tam sayı olmalıdır.',
    'ip' => ':Attribute geçerli bir IP adresi olmalıdır.',
    'ipv4' => ':Attribute geçerli bir IPv4 adresi olmalıdır.',
    'ipv6' => ':Attribute geçerli bir IPv6 adresi olmalıdır.',
    'json' => ':Attribute geçerli bir JSON metni olmalıdır.',
    'list' => ':Attribute bir liste olmalıdır.',
    'lowercase' => ':Attribute küçük harflerle yazılmalıdır.',
    'lt' => [
        'array' => ':Attribute :value öğeden az içermelidir.',
        'file' => ':Attribute :value kilobayttan küçük olmalıdır.',
        'numeric' => ':Attribute :value değerinden küçük olmalıdır.',
        'string' => ':Attribute :value karakterden kısa olmalıdır.',
    ],
    'lte' => [
        'array' => ':Attribute en fazla :value öğe içerebilir.',
        'file' => ':Attribute en fazla :value kilobayt olabilir.',
        'numeric' => ':Attribute :value ya da daha küçük olmalıdır.',
        'string' => ':Attribute en fazla :value karakter olabilir.',
    ],
    'mac_address' => ':Attribute geçerli bir MAC adresi olmalıdır.',
    'max' => [
        'array' => ':Attribute en fazla :max öğe içerebilir.',
        'file' => ':Attribute en fazla :max kilobayt olabilir.',
        'numeric' => ':Attribute en fazla :max olabilir.',
        'string' => ':Attribute en fazla :max karakter olabilir.',
    ],
    'max_digits' => ':Attribute en fazla :max haneli olabilir.',
    'mimes' => ':Attribute şu türlerden birinde bir dosya olmalıdır: :values.',
    'mimetypes' => ':Attribute şu türlerden birinde bir dosya olmalıdır: :values.',
    'min' => [
        'array' => ':Attribute en az :min öğe içermelidir.',
        'file' => ':Attribute en az :min kilobayt olmalıdır.',
        'numeric' => ':Attribute en az :min olmalıdır.',
        'string' => ':Attribute en az :min karakter olmalıdır.',
    ],
    'min_digits' => ':Attribute en az :min haneli olmalıdır.',
    'missing' => ':Attribute alanı gönderilmemelidir.',
    'missing_if' => ':Attribute alanı, :other :value olduğunda gönderilmemelidir.',
    'missing_unless' => ':Attribute alanı, :other :value olmadıkça gönderilmemelidir.',
    'missing_with' => ':Attribute alanı, :values varken gönderilmemelidir.',
    'missing_with_all' => ':Attribute alanı, :values birlikte varken gönderilmemelidir.',
    'multiple_of' => ':Attribute, :value sayısının katı olmalıdır.',
    'not_in' => 'Seçilen :attribute geçersiz.',
    'not_regex' => ':Attribute biçimi geçersiz.',
    'numeric' => ':Attribute bir sayı olmalıdır.',
    'password' => [
        'letters' => ':Attribute en az bir harf içermelidir.',
        'mixed' => ':Attribute en az bir büyük ve bir küçük harf içermelidir.',
        'numbers' => ':Attribute en az bir rakam içermelidir.',
        'symbols' => ':Attribute en az bir simge içermelidir.',
        'uncompromised' => 'Bu :attribute bir veri sızıntısında görülmüş. Lütfen başka bir :attribute seç.',
    ],
    'present' => ':Attribute alanı bulunmalıdır.',
    'present_if' => ':Attribute alanı, :other :value olduğunda bulunmalıdır.',
    'present_unless' => ':Attribute alanı, :other :value olmadıkça bulunmalıdır.',
    'present_with' => ':Attribute alanı, :values varken bulunmalıdır.',
    'present_with_all' => ':Attribute alanı, :values birlikte varken bulunmalıdır.',
    'prohibited' => ':Attribute alanı kullanılamaz.',
    'prohibited_if' => ':Attribute alanı, :other :value olduğunda kullanılamaz.',
    'prohibited_if_accepted' => ':Attribute alanı, :other kabul edildiğinde kullanılamaz.',
    'prohibited_if_declined' => ':Attribute alanı, :other reddedildiğinde kullanılamaz.',
    'prohibited_unless' => ':Attribute alanı, :other şunlardan biri olmadıkça kullanılamaz: :values.',
    'prohibits' => ':Attribute alanı varken :other gönderilemez.',
    'regex' => ':Attribute biçimi geçersiz.',
    'required' => ':Attribute alanı zorunludur.',
    'required_array_keys' => ':Attribute alanı şunları içermelidir: :values.',
    'required_if' => ':Attribute alanı, :other :value olduğunda zorunludur.',
    'required_if_accepted' => ':Attribute alanı, :other kabul edildiğinde zorunludur.',
    'required_if_declined' => ':Attribute alanı, :other reddedildiğinde zorunludur.',
    'required_unless' => ':Attribute alanı, :other şunlardan biri olmadıkça zorunludur: :values.',
    'required_with' => ':Attribute alanı, :values varken zorunludur.',
    'required_with_all' => ':Attribute alanı, :values birlikte varken zorunludur.',
    'required_without' => ':Attribute alanı, :values yokken zorunludur.',
    'required_without_all' => ':Attribute alanı, :values alanlarının hiçbiri yokken zorunludur.',
    'same' => ':Attribute ile :other aynı olmalıdır.',
    'size' => [
        'array' => ':Attribute :size öğe içermelidir.',
        'file' => ':Attribute :size kilobayt olmalıdır.',
        'numeric' => ':Attribute :size olmalıdır.',
        'string' => ':Attribute :size karakter olmalıdır.',
    ],
    'starts_with' => ':Attribute şunlardan biriyle başlamalıdır: :values.',
    'string' => ':Attribute bir metin olmalıdır.',
    'timezone' => ':Attribute geçerli bir saat dilimi olmalıdır.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'uploaded' => ':Attribute yüklenemedi.',
    'uppercase' => ':Attribute büyük harflerle yazılmalıdır.',
    'url' => ':Attribute geçerli bir bağlantı olmalıdır.',
    'ulid' => ':Attribute geçerli bir ULID olmalıdır.',
    'uuid' => ':Attribute geçerli bir UUID olmalıdır.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Messages for one attribute and rule, named "attribute.rule".
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'özel-mesaj',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | Readable names for the form fields used in the site's controllers.
    |
    */

    'attributes' => [
        'accent' => 'vurgu rengi',
        'action' => 'yapılacak işlem',
        'advertiser_company_name' => 'resmi şirket adı',
        'agree_rules' => 'site kuralları',
        'attachment' => 'ek dosya',
        'attachments' => 'ek dosyalar',
        'attachments.*' => 'ek dosya',
        'avatar' => 'profil fotoğrafı',
        'bio' => 'hakkımda',
        'body' => 'metin',
        'button_text' => 'düğme yazısı',
        'channel_id' => 'kanal',
        'code' => 'doğrulama kodu',
        'comment_policy' => 'yorum izni',
        'content_source' => 'kaynak',
        'cover' => 'kapak fotoğrafı',
        'cover_image' => 'kapak görseli',
        'current_password' => 'mevcut şifre',
        'delete_avatar' => 'profil fotoğrafını silme',
        'delete_cover' => 'kapak fotoğrafını silme',
        'description' => 'açıklama',
        'details' => 'ayrıntılar',
        'email' => 'e-posta',
        'ends_at' => 'yayın bitişi',
        'excerpt' => 'kısa açıklama',
        'external_username' => 'sosyal medya kullanıcı adı',
        'favicon' => 'site simgesi',
        'feed_default' => 'varsayılan akış',
        'full_name' => 'ad soyad',
        'gif_url' => 'GIF adresi',
        'image' => 'görsel',
        'images' => 'görseller',
        'images.*' => 'görsel',
        'instagram' => 'Instagram',
        'is_adult' => '18+ içerik',
        'is_panorama' => 'panorama',
        'location' => 'konum',
        'login_name' => 'kullanıcı adı ya da e-posta',
        'logo' => 'logo',
        'media' => 'görseller',
        'media.*' => 'görsel',
        'message' => 'mesaj',
        'meta_description' => 'arama motoru açıklaması',
        'muted_channels' => 'sessize alınan kanallar',
        'muted_channels.*' => 'sessize alınan kanal',
        'muted_words' => 'sessize alınan kelimeler',
        'name' => 'ad',
        'notification_preferences' => 'bildirim tercihleri',
        'notify_announcements' => 'duyuru bildirimleri',
        'notify_posts' => 'yazı bildirimleri',
        'notify_replies' => 'yanıt bildirimleri',
        'parent_id' => 'yanıtlanan yorum',
        'password' => 'şifre',
        'password_confirmation' => 'şifre tekrarı',
        'payer_name' => 'ödemeyi yapan kişi',
        'plan' => 'abonelik planı',
        'q' => 'arama metni',
        'reason' => 'neden',
        'recipient' => 'birim',
        'remember' => 'beni hatırla',
        'remove_cover' => 'kapak görselini kaldırma',
        'remove_image' => 'görseli kaldırma',
        'remove_media' => 'kaldırılacak görseller',
        'remove_media.*' => 'kaldırılacak görsel',
        'seconds' => 'okuma süresi',
        'selected_comments' => 'seçilen yorumlar',
        'selected_comments.*' => 'seçilen yorum',
        'show_adult_content' => '18+ içerik tercihi',
        'show_toc' => 'başlık listesi',
        'signature' => 'profil imzası',
        'slug' => 'bağlantı adı',
        'starts_at' => 'yayın başlangıcı',
        'subject' => 'konu',
        'tags' => 'etiketler',
        'target_url' => 'hedef bağlantı',
        'telegram' => 'Telegram',
        'theme' => 'tema',
        'threads' => 'Threads',
        'timezone' => 'saat dilimi',
        'title' => 'başlık',
        'token' => 'sıfırlama anahtarı',
        'username' => 'kullanıcı adı',
        'verification_code' => 'doğrulama kodu',
        'verification_reason' => 'başvuru açıklaması',
        'video_file' => 'video dosyası',
        'video_url' => 'video bağlantısı',
        'vote' => 'değerlendirme',
        'website' => 'web sitesi',
        'youtube' => 'YouTube',
    ],

    /*
    |--------------------------------------------------------------------------
    | Displayable Values
    |--------------------------------------------------------------------------
    |
    | Readable forms of rule parameters such as "after_or_equal:today".
    |
    */

    'values' => [
        'starts_at' => [
            'today' => 'bugün',
        ],
    ],

];
