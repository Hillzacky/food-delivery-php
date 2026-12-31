<?php
declare(strict_types=1);

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

while (ob_get_level() > 0) {
    ob_end_flush();
}
set_time_limit(0);
ignore_user_abort(true);

$config = require __DIR__ . '/../config/config.php';
$pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$lastId = (int)($_SERVER['HTTP_LAST_EVENT_ID'] ?? $_GET['last_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT id, platform, external_id, short_order_no, customer_name, total_amount, items_json, status, created_at 
    FROM orders 
    WHERE id > :last_id 
    ORDER BY id ASC 
    LIMIT 20
");

while (true) {
    if (connection_aborted()) {
        break;
    }

    $stmt->execute([':last_id' => $lastId]);
    $orders = $stmt->fetchAll();

    foreach ($orders as $order) {
        $lastId = (int)$order['id'];
        echo "id: {$lastId}\n";
        echo "event: new_order\n";
        echo "data: " . json_encode($order, JSON_UNESCAPED_UNICODE) . "\n\n";
    }

    echo ": ping " . time() . "\n\n";
    flush();
    sleep(1);
}
