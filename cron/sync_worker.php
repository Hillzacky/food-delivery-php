<?php
require __DIR__ . '/../src/FoodDeliveryClient.php';
$config = require __DIR__ . '/../config/config.php';

$client = new FoodDeliveryClient($config);
$pdo = new PDO($config['db']['dsn'], $config['db']['user'], $config['db']['pass']);

// 1. Pre-warm OAuth Token sebelum kedaluwarsa
foreach (['grabfood', 'gofood'] as $platform) {
    try {
        $client->getOAuthToken($platform);
        echo "[" . date('Y-m-d H:i:s') . "] Token $platform OK\n";
    } catch (Throwable $e) {
        error_log("Gagal refresh token $platform: " . $e->getMessage());
    }
}

// 2. Retry Outbox Queue (Aksi POS -> Platform yang gagal terkirim karena gangguan jaringan)
$stmt = $pdo->query("SELECT * FROM api_outbox WHERE status = 'PENDING' AND attempts < 5 LIMIT 20");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $job) {
    try {
        $res = $client->request($job['platform'], $job['method'], $job['endpoint'], json_decode($job['payload'], true));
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
