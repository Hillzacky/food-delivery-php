# PHP Native Food Delivery Integration (GoFood, GrabFood, ShopeeFood)

Library PHP 8.1+ Native tanpa dependensi eksternal untuk integrasi **GoFood**, **GrabFood**, dan **ShopeeFood**. Mendukung penerimaan *webhook* tervalidasi, normalisasi JSON lintas platform, *real-time streaming* via **Server-Sent Events (SSE)**, serta *outbox cron worker*.

## 0. Persyaratan Sistem
- PHP >= 8.1 dengan ekstensi `pdo_mysql`, `curl`, dan `json` aktif.
- MySQL >= 5.7 atau MariaDB >= 10.3.
- Web Server: Nginx, Apache, atau Laragon (Windows).
- Akses HTTPS publik (atau ngrok/Cloudflare Tunnel saat testing lokal) untuk menerima Webhook.

## 1. Struktur & Konfigurasi `.env`
Library ini membaca file `.env` yang berada **satu tingkat di luar direktori library** (`../.env`).

1. Salin `.env.example` ke root proyek Anda menjadi `.env`:
   ```bash
   cp .env.example ../.env
   ```
2. Isi kredensial API (`GRAB_*`, `GOFOOD_*`, `SHOPEE_*`) serta koneksi database (`DB_DSN`, `DB_USER`, `DB_PASS`) pada file `.env` tersebut.

## 2. Instalasi Database
Impor skema database yang tersedia:
```bash
mysql -u root -p < database.sql
```

Pastikan direktori `storage/` memiliki izin tulis untuk menyimpan cache token OAuth2:
```bash
mkdir -p storage && chmod -R 775 storage
```

## 3. Pengaturan Web Server untuk SSE
Agar koneksi *real-time* `public/sse.php` tidak tertahan oleh *output buffering*:
- **Nginx:**
  ```nginx
  location ~ /sse\.php\$ {
      fastcgi_buffering off;
      proxy_buffering off;
      include fastcgi_params;
      fastcgi_pass unix:/run/php/php8.2-fpm.sock;
      fastcgi_param SCRIPT_FILENAME \(document_root\)fastcgi_script_name;
  }
  ```
- **Apache / Laragon:** Tambahkan di `.htaccess`:
  ```apache
  <Files "sse.php">
      SetEnv no-gzip 1
  </Files>
  ```

## 4. Menjalankan Cron Worker
Daftarkan `cron/sync_worker.php` untuk pembaruan token OAuth2 otomatis dan pengiriman ulang antrean `api_outbox`:
```cron
* * * * * /usr/bin/php /path/to/libfood/cron/sync_worker.php >> /path/to/libfood/storage/cron.log 2>&1
```

## 5. Endpoint Integrasi
- **Webhook Receiver:** `POST /libfood/public/webhook.php?platform={grabfood|gofood|shopeefood}`
- **SSE Real-Time Stream:** `GET /libfood/public/sse.php?last_id=0`
- **Aksi Operasional (Panic Close & Sync Stock):** `POST /libfood/public/actions.php`
  - Tutup/Buka Darurat: `action=toggle_panic&closed=1` (atau `0`)
  - Sinkronisasi Stok: `action=sync_stock&sku=SKU-01&qty=0`
