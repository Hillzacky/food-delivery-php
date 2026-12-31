<?php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Penting jika memakai Nginx

// Matikan output buffering PHP
while (ob_get_level() > 0) {
    ob_end_flush();
}
set_time_limit(0);

$config = require __DIR__ . '/../config/config.php';
$pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass']);

$lastId = (int)($_SERVER['HTTP_LAST_EVENT_ID'] ?? $_GET['last_id'] ?? 0);

while (true) {
    if (connection_aborted()) {
        break;
    }

    $stmt = $pdo->prepare("SELECT id, platform, external_id, raw_payload, status, created_at FROM orders WHERE id > ? ORDER BY id ASC LIMIT 20");
    $stmt->execute([$lastId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($orders as $order) {
        $lastId = (int)$order['id'];
        echo "id: {$lastId}\n";
        echo "event: new_order\n";
        echo "data: " . json_encode($order) . "\n\n";
    }

    // Kirim heartbeat tiap siklus agar koneksi tidak diputus proxy/browser
    echo ": ping\n\n";
    flush();

    sleep(1); // Cek database setiap 1 detik
}
