# PHP Native Food Delivery Integration (GoFood, GrabFood, ShopeeFood)

Integrasi POS mandiri berbasis **PHP 8.1+ Native** tanpa framework eksternal dengan dukungan **Webhook Receiver**, **Normalisasi JSON**, **Real-Time SSE (Server-Sent Events)**, dan **Cron Outbox Worker**.

## 1. Persyaratan Sistem
- PHP >= 8.1 dengan ekstensi `pdo_mysql`, `curl`, dan `json` aktif.
- MySQL >= 5.7 atau MariaDB >= 10.3.
- Web Server: Nginx, Apache, atau Laragon (Windows).
- Akses HTTPS publik (atau ngrok/Cloudflare Tunnel saat testing lokal) untuk menerima Webhook.

## 2. Langkah Instalasi

### A. Setup Database
1. Buat database dan tabel dengan mengimpor file `database.sql`:
   ```bash
   mysql -u root -p < database.sql
   ```
2. Pastikan folder `storage/` memiliki izin tulis (*writable*) agar token OAuth2 bisa disimpan:
   ```bash
   mkdir -p storage && chmod -R 775 storage
   ```

### B. Konfigurasi Kredensial & Fitur
1. Buka file `config/config.php`.
2. Isi kredensial database (`dsn`, `user`, `pass`).
3. Isi kredensial API masing-masing platform (`client_id`, `client_secret`, `partner_id`, `partner_key`, dan `webhook_secret`).
4. Sesuaikan pengaturan pada bagian `'features'`:
   - `auto_accept_order`: Set `true` untuk menerima pesanan otomatis saat toko buka.
   - `auto_out_of_stock`: Set `true` untuk menutup menu otomatis saat stok POS = 0.
   - `channel_markup_percent`: Atur persentase kenaikan harga per platform.

### C. Konfigurasi Web Server untuk SSE (Penting)
Agar koneksi *real-time* SSE tidak tertahan oleh buffer server:
- **Nginx:** Tambahkan konfigurasi berikut pada blok `location ~ \.php$`:
  ```nginx
  fastcgi_buffering off;
  proxy_buffering off;
  ```
- **Apache / Laragon:** Pastikan `mod_deflate` atau `gzip` tidak mengompresi endpoint `sse.php`. Tambahkan di `.htaccess` dalam folder `public/`:
  ```apache
  <Files "sse.php">
      SetEnv no-gzip 1
  </Files>
  ```

### D. Aktivasi Cron Job
Tambahkan jadwal cron berikut agar *token* OAuth2 diperbarui otomatis dan antrean aksi (`api_outbox`) terkirim meski sempat terjadi gangguan jaringan:
```bash
crontab -e
```
Masukkan baris berikut:
```cron
* * * * * /usr/bin/php /path/ke/project/cron/sync_worker.php >> /path/ke/project/storage/cron.log 2>&1
```

## 3. Cara Pemakaian

### A. Daftarkan URL Webhook ke Portal Partner
Arahkan URL Webhook di dashboard developer masing-masing platform ke endpoint `public/webhook.php` dengan parameter `platform`:
- **GrabFood:** `https://domain.com`
- **GoFood:** `https://domain.com`
- **ShopeeFood:** `https://domain.com`

### B. Buka Layar Kasir Real-Time
Buka `https://domain.com` di browser kasir. Koneksi SSE akan otomatis membaca pesanan baru dari tabel `orders` dan memunculkan notifikasi tanpa perlu *refresh* halaman.

### C. Menggunakan Fitur Panic Button & Sinkronisasi Stok
Kirim HTTP `POST` ke `public/actions.php`:
- **Tutup Toko Darurat (Semua Platform):**
  ```bash
  curl -X POST https://domain.com -d "action=toggle_panic&closed=1"
  ```
- **Update Stok Menu (Otomatis Nonaktif jika 0):**
  ```bash
  curl -X POST https://domain.com -d "action=sync_stock&sku=AYM-01&qty=0"
  ```
