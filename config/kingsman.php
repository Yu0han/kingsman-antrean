<?php

return [
    'brand' => env('KINGSMAN_BRAND', 'Kingsman Barbershop'),
    'instagram' => env('KINGSMAN_INSTAGRAM', 'kingsmanbarbershop.palu'),

    // Batas berapa kali nomor dipanggil sebelum dilewati (hanya informasi untuk pelanggan).
    'max_calls' => 3,

    'payment' => [
        // "midtrans" = QRIS/e-wallet otomatis, "manual" = transfer + upload bukti, dicek kasir.
        'driver' => env('PAYMENT_DRIVER', 'manual'),
        'expire_minutes' => (int) env('PAYMENT_EXPIRE_MINUTES', 30),
        'manual' => [
            'bank_name' => env('MANUAL_BANK_NAME', 'BCA'),
            'account_number' => env('MANUAL_ACCOUNT_NUMBER', '0000000000'),
            'account_holder' => env('MANUAL_ACCOUNT_HOLDER', 'Kingsman Barbershop'),
            // Opsional: gambar QRIS statis di public/, mis. "img/qris.png"
            'qris_image' => env('MANUAL_QRIS_IMAGE'),
        ],
        'midtrans' => [
            'server_key' => env('MIDTRANS_SERVER_KEY'),
            'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        ],
    ],

    'whatsapp' => [
        // "fonnte" atau "log" (hanya dicatat, tidak dikirim — untuk uji coba)
        'driver' => env('WHATSAPP_DRIVER', 'log'),
        'fonnte_token' => env('FONNTE_TOKEN'),
        'booking_reminder_minutes' => (int) env('BOOKING_REMINDER_MINUTES', 60),
    ],
];
