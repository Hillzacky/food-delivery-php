<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use hillzacky\libfood\FoodDeliveryClient;
use hillzacky\libfood\PayloadNormalizer;

// Muat konfigurasi dari vendor (otomatis membaca .env di root proyek Anda)
$config = require __DIR__ . '/vendor/hillzacky/libfood/config/config.php';

$client = new FoodDeliveryClient($config);
$hargaGrab = PayloadNormalizer::calculateChannelPrice(30000, 'grabfood', $config);

echo "Harga GrabFood: Rp " . number_format($hargaGrab, 0, ',', '.') . "\n";

// Contoh A: Menghitung harga jual channel berdasarkan markup di .env
$hargaDasar = 30000;
$hargaGrab  = PayloadNormalizer::calculateChannelPrice($hargaDasar, 'grabfood', $config);
echo "Harga Dasar: {$hargaDasar} | Harga GrabFood: {$hargaGrab}\n";

// Contoh B: Menormalisasi payload mentah dari GrabFood secara langsung
$rawGrabWebhook = [
    'orderID' => 'GF-998877',
    'shortOrderNumber' => 'B-12',
    'eater' => ['name' => 'Andi'],
    'price' => ['subtotal' => 7200000],
    'items' => [
        ['id' => 'SKU-01', 'name' => 'Nasi Goreng Spesial', 'quantity' => 2, 'price' => 3600000, 'specifications' => 'Pedas']
    ]
];
$normalizedOrder = PayloadNormalizer::normalize('grabfood', $rawGrabWebhook);
print_r($normalizedOrder);

// Contoh C: Mengirim request API keluar secara manual (misal: cek menu / update status)
/*
$response = $client->request('grabfood', 'GET', '/partner/v1/merchant/menu');
print_r($response);
*/

// Contoh D: Mengonsumsi Real-Time SSE Stream dari PHP CLI / Worker lain
/*
$sseUrl = 'http://localhost/libfood/public/sse.php?last_id=0';
$stream = fopen($sseUrl, 'r');
while (!feof($stream)) {
    $line = fgets($stream);
    if ($line !== false && str_starts_with($line, 'data: ')) {
        $orderData = json_decode(substr($line, 6), true);
        // Proses data pesanan real-time di sistem Anda
        print_r($orderData);
    }
}
fclose($stream);
*/
