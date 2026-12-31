<?php
declare(strict_types=1);

// Gunakan Composer autoload jika tersedia, atau fallback ke autoloader native
$composerAutoload = dirname(__DIR__, 3) . '/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
} else {
    require_once __DIR__ . '/../src/autoload.php';
}

use hillzacky\libfood\EnvLoader;

// Deteksi lokasi .env otomatis (di root proyek saat via Composer atau 1 level di luar folder manual)
$possibleEnvPaths = [
    dirname(__DIR__, 4) . '/.env', // Jika di-install di vendor/hillzacky/libfood/
    dirname(__DIR__, 2) . '/.env', // Jika diletakkan manual di /project-root/libfood/
];

$envLoaded = false;
foreach ($possibleEnvPaths as $envPath) {
    if (file_exists($envPath)) {
        EnvLoader::load($envPath);
        $envLoaded = true;
        break;
    }
}

if (!$envLoaded) {
    throw new RuntimeException('File .env tidak ditemukan di root proyek.');
}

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
