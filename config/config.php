<?php

return [
    'db' => [
        'dsn'  => 'mysql:host=127.0.0.1;dbname=pos_delivery;charset=utf8mb4',
        'user' => 'root',
        'pass' => '',
    ],

    // Pengaturan Fitur Operasional POS
    'features' => [
        // 1. Otomatis terima pesanan masuk jika toko tidak dalam mode Panic Close
        'auto_accept_order' => true,

        // 2. Otomatis nonaktifkan menu di platform saat stok POS = 0
        'auto_out_of_stock' => true,

        // 3. Konfigurasi Cetak Struk Dapur Otomatis (ESC/POS Network Printer)
        'auto_print' => [
            'enabled' => false,
            'printer_ip' => '192.168.1.200',
            'printer_port' => 9100,
        ],

        // 4. Persentase markup harga per channel untuk menutup komisi aplikasi
        'channel_markup_percent' => [
            'grabfood'   => 20, // +20%
            'gofood'     => 20, // +20%
            'shopeefood' => 18, // +18%
        ],
    ],

    // Kredensial API Platform
    'grabfood' => [
        'env'            => 'sandbox',
        'base_url'       => 'https://grab.com',
        'oauth_url'      => 'https://grab.com',
        'merchant_id'    => 'YOUR_GRAB_MERCHANT_ID',
        'client_id'      => 'YOUR_GRAB_CLIENT_ID',
        'client_secret'  => 'YOUR_GRAB_CLIENT_SECRET',
        'webhook_secret' => 'YOUR_GRAB_WEBHOOK_SECRET',
    ],
    'gofood' => [
        'base_url'       => 'https://gobiz.co.id',
        'outlet_id'      => 'YOUR_GOFOOD_OUTLET_ID',
        'client_id'      => 'YOUR_GOFOOD_CLIENT_ID',
        'client_secret'  => 'YOUR_GOFOOD_CLIENT_SECRET',
        'webhook_secret' => 'YOUR_GOFOOD_WEBHOOK_SECRET',
    ],
    'shopeefood' => [
        'base_url'    => 'https://shopeemobile.com',
        'shop_id'     => 987654,
        'partner_id'  => 123456,
        'partner_key' => 'YOUR_SHOPEE_PARTNER_KEY',
    ],
];
