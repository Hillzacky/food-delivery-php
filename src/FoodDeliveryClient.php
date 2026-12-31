<?php
declare(strict_types=1);

namespace hillzacky\libfood;

use InvalidArgumentException;
use RuntimeException;

class FoodDeliveryClient
{
    private array $config;
    private string $tokenFile;

    public function __construct(array $config, string $tokenFile = __DIR__ . '/../storage/tokens.json')
    {
        $this->config = $config;
        $this->tokenFile = $tokenFile;

        $dir = dirname($this->tokenFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    public function getOAuthToken(string $platform, bool $forceRefresh = false): string
    {
        $cache = file_exists($this->tokenFile) ? json_decode((string)file_get_contents($this->tokenFile), true) : [];

        if (!$forceRefresh && isset($cache[$platform]) && $cache[$platform]['expires_at'] > (time() + 60)) {
            return $cache[$platform]['access_token'];
        }

        if ($platform === 'grabfood') {
            $url = $this->config['grabfood']['oauth_url'];
            $payload = [
                'client_id'     => $this->config['grabfood']['client_id'],
                'client_secret' => $this->config['grabfood']['client_secret'],
                'grant_type'    => 'client_credentials',
                'scope'         => 'food.partner_api',
            ];
        } elseif ($platform === 'gofood') {
            $url = $this->config['gofood']['base_url'] . '/oauth/token';
            $payload = [
                'client_id'     => $this->config['gofood']['client_id'],
                'client_secret' => $this->config['gofood']['client_secret'],
                'grant_type'    => 'client_credentials',
            ];
        } else {
            throw new InvalidArgumentException("Platform OAuth tidak didukung: {$platform}");
        }

        $res = $this->httpRequest('POST', $url, ['Content-Type: application/json'], json_encode($payload));
        $data = json_decode($res['body'], true);

        if (empty($data['access_token'])) {
            throw new RuntimeException("Gagal mendapatkan token {$platform}: " . $res['body']);
        }

        $cache[$platform] = [
            'access_token' => $data['access_token'],
            'expires_at'   => time() + (int)($data['expires_in'] ?? 3600),
        ];

        file_put_contents($this->tokenFile, json_encode($cache, JSON_PRETTY_PRINT), LOCK_EX);
        return $data['access_token'];
    }

    public function request(string $platform, string $method, string $path, array $body = []): array
    {
        $jsonBody = empty($body) ? '' : (string)json_encode($body);

        if ($platform === 'shopeefood') {
            $partnerId  = (int)$this->config['shopeefood']['partner_id'];
            $partnerKey = (string)$this->config['shopeefood']['partner_key'];
            $timestamp  = time();
            $baseString = "{$partnerId}{$path}{$timestamp}";
            $sign       = hash_hmac('sha256', $baseString, $partnerKey);

            $url = sprintf(
                '%s%s?partner_id=%d&timestamp=%d&sign=%s',
                $this->config['shopeefood']['base_url'],
                $path,
                $partnerId,
                $timestamp,
                $sign
            );
            $headers = ['Content-Type: application/json'];
        } else {
            $token   = $this->getOAuthToken($platform);
            $url     = $this->config[$platform]['base_url'] . $path;
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ];
        }

        return $this->httpRequest($method, $url, $headers, $jsonBody);
    }

    private function httpRequest(string $method, string $url, array $headers, string $body = ''): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 10,
        ]);

        if ($body !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new RuntimeException("cURL Error: {$error}");
        }

        return ['status' => $httpCode, 'body' => (string)$response];
    }
}
