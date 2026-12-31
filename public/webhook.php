<?php
declare(strict_types=1);

header('Content-Type: application/json');

$config = require __DIR__ . '/../config/config.php';

use hillzacky\libfood\PayloadNormalizer;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$platform = strtolower(trim($_GET['platform'] ?? ''));
$rawBody  = (string)file_get_contents('php://input');
$data     = json_decode($rawBody, true);

if (!in_array($platform, ['grabfood', 'gofood', 'shopeefood'], true) || !is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid platform or JSON payload']);
    exit;
}

$signatureHeader = $_SERVER['HTTP_X_SIGNATURE'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$secret = (string)($config[$platform]['webhook_secret'] ?? $config[$platform]['partner_key'] ?? '');

if ($secret !== '' && $signatureHeader !== '') {
    $expected = hash_hmac('sha256', $rawBody, $secret);
    if (!hash_equals($expected, $signatureHeader)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid webhook signature']);
        exit;
    }
}

try {
    $normalized = PayloadNormalizer::normalize($platform, $data);

    $pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $isPanicClosed = (bool)$pdo->query("SELECT is_panic_closed FROM store_settings WHERE id = 1")->fetchColumn();
    $autoAccept = ($config['features']['auto_accept_order'] ?? false) && !$isPanicClosed;
    $initialStatus = $autoAccept ? 'ACCEPTED' : 'NEW';

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO orders 
        (platform, external_id, short_order_no, customer_name, total_amount, items_json, raw_payload, status, created_at) 
        VALUES 
        (:platform, :external_id, :short_order_no, :customer_name, :total_amount, :items_json, :raw_payload, :status, NOW())
    ");

    $stmt->execute([
        ':platform'       => $normalized['platform'],
        ':external_id'    => $normalized['external_id'],
        ':short_order_no' => $normalized['short_order_no'],
        ':customer_name'  => $normalized['customer_name'],
        ':total_amount'   => $normalized['total_amount'],
        ':items_json'     => json_encode($normalized['items'], JSON_UNESCAPED_UNICODE),
        ':raw_payload'    => $rawBody,
        ':status'         => $initialStatus,
    ]);

    $insertedId = (int)$pdo->lastInsertId();

    if ($insertedId > 0 && $autoAccept) {
        [$method, $endpoint, $payload] = match ($platform) {
            'grabfood'   => ['PUT', "/partner/v1/orders/{$normalized['external_id']}/accept", ['toState' => 'ACCEPTED']],
            'gofood'     => ['POST', "/v1/outlets/{$config['gofood']['outlet_id']}/orders/{$normalized['external_id']}/accept", []],
            'shopeefood' => ['POST', '/api/v2/order/confirm_order', ['shop_id' => $config['shopeefood']['shop_id'], 'order_sn' => $normalized['external_id']]],
        };

        $pdo->prepare("INSERT INTO api_outbox (platform, method, endpoint, payload, status, created_at) VALUES (?, ?, ?, ?, 'PENDING', NOW())")
            ->execute([$platform, $method, $endpoint, json_encode($payload)]);
    }

    http_response_code(200);
    echo json_encode(['status' => 'ok', 'order_id' => $insertedId, 'accepted' => $autoAccept]);
} catch (Throwable $e) {
    error_log("[Webhook Error - {$platform}]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal Server Error']);
}
