<?php

return [

    // Gizlilik sayfasında görünen iletişim adresi; boşsa yazılmaz.
    'contact' => env('CONTACT_EMAIL'),

    // Kullanıcı kendi rengini seçmediyse illerin boyandığı renk.
    'default_color' => '#e2583e',

    // Renk seçicide hazır gelen palet. Kullanıcı ayrıca özel renk girebilir.
    'palette' => [
        '#e2583e' => 'Kiremit',
        '#e09f1f' => 'Safran',
        '#4d8b57' => 'Çam',
        '#128c8c' => 'Turkuaz',
        '#0ea5e9' => 'Gök mavisi',
        '#4757b8' => 'Çivit',
        '#93508f' => 'Erguvan',
        '#d9567f' => 'Gül',
    ],

];
