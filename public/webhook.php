<?php
header('Content-Type: application/json');
$config = require __DIR__ . '/../config/config.php';

$platform = $_GET['platform'] ?? '';
$rawBody  = file_get_contents('php://input');
$data     = json_decode($rawBody, true);

if (!in_array($platform, ['grabfood', 'gofood', 'shopeefood'], true) || !$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid platform or payload']);
    exit;
}

// Validasi Signature Header (Contoh HMAC)
$signatureHeader = $_SERVER['HTTP_X_SIGNATURE'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$secret = $config[$platform]['webhook_secret'] ?? $config[$platform]['partner_key'] ?? '';
if ($secret && $signatureHeader) {
    $expected = hash_hmac('sha256', $rawBody, $secret);
    if (!hash_equals($expected, $signatureHeader)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }
}

$pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass']);
$externalId = $data['orderID'] ?? $data['order_id'] ?? $data['data']['order_sn'] ?? uniqid();

// Idempotency Check: Cegah pesanan ganda jika platform mengirim ulang webhook
$stmt = $pdo->prepare("INSERT IGNORE INTO orders (platform, external_id, raw_payload, status, created_at) VALUES (?, ?, ?, 'NEW', NOW())");
$stmt->execute([$platform, $externalId, $rawBody]);

http_response_code(200);
echo json_encode(['status' => 'ok']);
