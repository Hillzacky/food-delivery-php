<?php
declare(strict_types=1);

namespace hillzacky\libfood;

use RuntimeException;

class EnvLoader
{
    public static function load(string $envPath): void
    {
        if (!file_exists($envPath)) {
            throw new RuntimeException("File .env tidak ditemukan di: {$envPath}");
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value);

            // Hapus tanda kutip pembungkus jika ada
            if (strlen($value) >= 2 && (
                ($value[0] === '"' && $value[-1] === '"') ||
                ($value[0] === "'" && $value[-1] === "'")
            )) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$name] = $value;
            putenv("{$name}={$value}");
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
            return $default;
        }

        return match (strtolower((string)$val)) {
            'true'  => true,
            'false' => false,
            default => $val,
        };
    }
}
