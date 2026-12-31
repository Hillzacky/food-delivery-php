<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use hillzacky\libfood\EnvLoader;

// Ambil file .env yang berada 1 tingkat di luar folder library (libfood/)
$externalEnvPath = dirname(__DIR__, 2) . '/.env';
EnvLoader::load($externalEnvPath);

return [
    'db' => [
        'dsn'  => EnvLoader::get('DB_DSN', 'mysql:host=127.0.0.1;dbname=pos_delivery;charset=utf8mb4'),
        'user' => EnvLoader::get('DB_USER', 'root'),
        'pass' => EnvLoader::get('DB_PASS', ''),
    ],
    'features' => [
        'auto_accept_order' => (bool)EnvLoader::get('FEATURE_AUTO_ACCEPT', true),
        'auto_out_of_stock' => (bool)EnvLoader::get('FEATURE_AUTO_OOS', true),
        'channel_markup_percent' => [
            'grabfood'   => (float)EnvLoader::get('MARKUP_GRABFOOD', 20),
            'gofood'     => (float)EnvLoader::get('MARKUP_GOFOOD', 20),
            'shopeefood' => (float)EnvLoader::get('MARKUP_SHOPEEFOOD', 18),
        ],
    ],
    'grabfood' => [
        'env'            => EnvLoader::get('GRAB_ENV', 'sandbox'),
        'base_url'       => EnvLoader::get('GRAB_BASE_URL'),
        'oauth_url'      => EnvLoader::get('GRAB_OAUTH_URL'),
        'merchant_id'    => EnvLoader::get('GRAB_MERCHANT_ID'),
        'client_id'      => EnvLoader::get('GRAB_CLIENT_ID'),
        'client_secret'  => EnvLoader::get('GRAB_CLIENT_SECRET'),
        'webhook_secret' => EnvLoader::get('GRAB_WEBHOOK_SECRET'),
    ],
    'gofood' => [
        'base_url'       => EnvLoader::get('GOFOOD_BASE_URL'),
        'outlet_id'      => EnvLoader::get('GOFOOD_OUTLET_ID'),
        'client_id'      => EnvLoader::get('GOFOOD_CLIENT_ID'),
        'client_secret'  => EnvLoader::get('GOFOOD_CLIENT_SECRET'),
        'webhook_secret' => EnvLoader::get('GOFOOD_WEBHOOK_SECRET'),
    ],
    'shopeefood' => [
        'base_url'    => EnvLoader::get('SHOPEE_BASE_URL'),
        'shop_id'     => (int)EnvLoader::get('SHOPEE_SHOP_ID', 0),
        'partner_id'  => (int)EnvLoader::get('SHOPEE_PARTNER_ID', 0),
        'partner_key' => EnvLoader::get('SHOPEE_PARTNER_KEY'),
    ],
];
