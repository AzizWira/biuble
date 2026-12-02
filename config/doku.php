<?php

return [
    'client_id' => env('DOKU_CLIENT_ID'),
    'secret' => env('DOKU_SECRET'),
    'production' => env('DOKU_PRODUCTION', false),
    // Explicit opt-in after channel and merchant activation.
    'enabled' => env('DOKU_ENABLED', false),
    'channels' => ['QRIS' => 'QRIS', 'VIRTUAL_ACCOUNT_BCA' => 'Virtual Account BCA',
        'VIRTUAL_ACCOUNT_BANK_MANDIRI' => 'Virtual Account Mandiri',
        'VIRTUAL_ACCOUNT_BNI' => 'Virtual Account BNI', 'EMONEY_DANA' => 'DANA',
        'VIRTUAL_ACCOUNT_BRI' => 'Virtual Account BRI',
        'VIRTUAL_ACCOUNT_BANK_PERMATA' => 'Virtual Account Permata',
        'VIRTUAL_ACCOUNT_BANK_CIMB' => 'Virtual Account CIMB Niaga',
        'VIRTUAL_ACCOUNT_BANK_DANAMON' => 'Virtual Account Danamon',
        'VIRTUAL_ACCOUNT_BANK_SYARIAH_MANDIRI' => 'Virtual Account BSI',
        'VIRTUAL_ACCOUNT_DOKU' => 'Virtual Account DOKU',
        'VIRTUAL_ACCOUNT_MAYBANK' => 'Virtual Account Maybank',
        'VIRTUAL_ACCOUNT_BNC' => 'Virtual Account Bank Neo Commerce',
        'VIRTUAL_ACCOUNT_BTN' => 'Virtual Account BTN',
        'EMONEY_SHOPEEPAY' => 'ShopeePay', 'EMONEY_OVO' => 'OVO',
        'EMONEY_LINKAJA' => 'LinkAja', 'EMONEY_DOKU' => 'DOKU e-Wallet',
        'ONLINE_TO_OFFLINE_INDOMARET' => 'Indomaret', 'ONLINE_TO_OFFLINE_ALFA' => 'Alfamart / Alfa Group',
        'CREDIT_CARD' => 'Kartu kredit'],
];

