<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';

use hillzacky\libfood\FoodDeliveryClient;

$client = new FoodDeliveryClient($config);
$pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// 1. Pre-warm token OAuth2 sebelum expired
foreach (['grabfood', 'gofood'] as $platform) {
    try {
        $client->getOAuthToken($platform);
        echo "[" . date('Y-m-d H:i:s') . "] Token {$platform} refreshed\n";
    } catch (Throwable $e) {
        error_log("Token refresh error ({$platform}): " . $e->getMessage());
    }
}

// 2. Eksekusi antrean api_outbox
$stmt = $pdo->query("SELECT * FROM api_outbox WHERE status = 'PENDING' AND attempts < 5 ORDER BY id ASC LIMIT 20");
foreach ($stmt->fetchAll() as $job) {
    try {
        $payload = $job['payload'] ? json_decode($job['payload'], true) : [];
        $res = $client->request($job['platform'], $job['method'], $job['endpoint'], $payload);

        if ($res['status'] >= 200 && $res['status'] < 300) {
            $pdo->prepare("UPDATE api_outbox SET status = 'SENT', updated_at = NOW() WHERE id = ?")->execute([$job['id']]);
        } else {
            throw new RuntimeException("HTTP {$res['status']}: {$res['body']}");
        }
    } catch (Throwable $e) {
        $pdo->prepare("UPDATE api_outbox SET attempts = attempts + 1, last_error = ? WHERE id = ?")
            ->execute([$e->getMessage(), $job['id']]);
    }
}
