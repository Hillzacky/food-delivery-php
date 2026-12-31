<?php
header('Content-Type: application/json');
require __DIR__ . '/../src/FoodDeliveryClient.php';
$config = require __DIR__ . '/../config/config.php';
$pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass']);

$action = $_POST['action'] ?? '';

if ($action === 'toggle_panic') {
    $isClosed = (int)($_POST['closed'] ?? 1); // 1 = Tutup Darurat, 0 = Buka Normal
    $pdo->prepare("UPDATE store_settings SET is_panic_closed = ? WHERE id = 1")->execute([$isClosed]);

    // Masukkan perintah tutup/buka toko ke api_outbox untuk dieksekusi cron secara paralel
    $jobs = [
        ['grabfood', 'PUT', '/partner/v1/merchant/pause', ['isPause' => (bool)$isClosed, 'duration' => '24h']],
        ['gofood', 'POST', "/v1/outlets/{$config['gofood']['outlet_id']}/status", ['status' => $isClosed ? 'CLOSED' : 'OPEN']],
        ['shopeefood', 'POST', '/api/v2/shop/update_status', ['shop_id' => $config['shopeefood']['shop_id'], 'status' => $isClosed ? 2 : 1]],
    ];

    $stmt = $pdo->prepare("INSERT INTO api_outbox (platform, method, endpoint, payload) VALUES (?, ?, ?, ?)");
    foreach ($jobs as [$platform, $method, $endpoint, $payload]) {
        $stmt->execute([$platform, $method, $endpoint, json_encode($payload)]);
    }

    echo json_encode(['status' => 'ok', 'is_panic_closed' => $isClosed]);
    exit;
}

if ($action === 'sync_stock') {
    $sku = $_POST['sku'] ?? '';
    $qty = (int)($_POST['qty'] ?? 0);

    $pdo->prepare("UPDATE menu_mapping SET stock_qty = ? WHERE pos_sku = ?")->execute([$qty, $sku]);

    if ($config['features']['auto_out_of_stock'] && $qty <= 0) {
        $menu = $pdo->prepare("SELECT * FROM menu_mapping WHERE pos_sku = ?");
        $menu->execute([$sku]);
        $row = $menu->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $stmt = $pdo->prepare("INSERT INTO api_outbox (platform, method, endpoint, payload) VALUES (?, ?, ?, ?)");
            if ($row['grabfood_item_id']) {
                $stmt->execute(['grabfood', 'PUT', '/partner/v1/menu', ['itemID' => $row['grabfood_item_id'], 'availableStatus' => 'UNAVAILABLE']]);
            }
            if ($row['gofood_item_id']) {
                $stmt->execute(['gofood', 'PATCH', "/v1/outlets/{$config['gofood']['outlet_id']}/items/{$row['gofood_item_id']}", ['in_stock' => false]]);
            }
            if ($row['shopeefood_item_id']) {
                $stmt->execute(['shopeefood', 'POST', '/api/v2/item/update_stock', ['item_id' => (int)$row['shopeefood_item_id'], 'stock' => 0]]);
            }
        }
    }

    echo json_encode(['status' => 'ok', 'sku' => $sku, 'qty' => $qty]);
    exit;
}
