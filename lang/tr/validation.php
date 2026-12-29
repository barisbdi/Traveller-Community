<?php

return [
    'after' => ':Attribute :date tarihinden sonra olmalı.',
    'array' => ':Attribute bir liste olmalı.',
    'before_or_equal' => ':Attribute gelecekte olamaz.',
    'boolean' => ':Attribute evet veya hayır olmalı.',
    'confirmed' => 'Şifreler birbiriyle eşleşmiyor.',
    'current_password' => 'Şifre hatalı.',
    'date_format' => ':Attribute geçerli bir tarih olmalı.',
    'email' => 'Geçerli bir e-posta adresi yazın.',
    'file' => ':Attribute bir dosya olmalı.',
    'hex_color' => 'Renk #1a2b3c biçiminde olmalı.',
    'max' => [
        'array' => 'En fazla :max :attribute eklenebilir.',
        'file' => ':Attribute en fazla :max KB olabilir.',
        'numeric' => ':Attribute en fazla :max olabilir.',
        'string' => ':Attribute en fazla :max karakter olabilir.',
    ],
    'min' => [
        'array' => 'En az :min :attribute seçin.',
        'file' => ':Attribute en az :min KB olmalı.',
        'numeric' => ':Attribute en az :min olmalı.',
        'string' => ':Attribute en az :min karakter olmalı.',
    ],
    'required' => ':Attribute gerekli.',
    'size' => [
        'string' => ':Attribute :size karakter olmalı.',
    ],
    'starts_with' => ':Attribute geçerli değil.',
    'string' => ':Attribute metin olmalı.',
    'unique' => 'Bu :attribute ile zaten bir hesap var.',

    'custom' => [
        'username' => [
            'regex' => 'Yalnızca a-z harfleri, rakam ve alt çizgi kullan.',
            'not_in' => 'Bu kullanıcı adı alınamaz.',
            'unique' => 'Bu kullanıcı adı alınmış.',
        ],
    ],

    'attributes' => [
        'username' => 'kullanıcı adı',
        'body' => 'tavsiye',
        'bio' => 'biyografi',
        'photo' => 'fotoğraf',
        'links' => 'bağlantılar',
        'links.*' => 'bağlantı',
        'name' => 'ad',
        'email' => 'e-posta',
        'password' => 'şifre',
        'current_password' => 'mevcut şifre',
        'title' => 'başlık',
        'note' => 'not',
        'visited_at' => 'ziyaret tarihi',
        'color' => 'renk',
    ],
];
