<?php

return [

    'dozvoljeni_domen' => env('ALLOWED_EMAIL_DOMAIN', 'raf.rs'),

    'admin_mejlovi' => array_values(array_filter(array_map(
        fn ($mejl) => strtolower(trim($mejl)),
        explode(',', (string) env('ADMIN_EMAILS', ''))
    ))),

];
