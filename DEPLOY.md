# Panduan Deploy Produksi (Kaeggie)

> **Langkah Pertama Wajib:** Regenerate kunci Midtrans Sandbox di dashboard Midtrans (Settings, Access Keys) sebelum deploy pertama. Jangan pernah memasukkan kunci ke repo.

Dokumen ini berisi daftar periksa untuk men-deploy aplikasi **Kaeggie** (Laravel 12) ke server produksi.

---

## 1. Prasyarat Server
- PHP 8.2+ beserta ekstensi standar Laravel (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`)
- Composer
- Node.js 20+ & npm (untuk build aset frontend)
- Database server (MySQL atau SQLite)
- Web server (Nginx atau Apache) dengan HTTPS aktif

---

## 2. Persiapan Repository
- Ambil kode terbaru dari branch produksi (`main`).
- Pastikan tidak ada file `.env`, kunci API, atau kredensial yang ikut ter-commit di repository.

---

## 3. Konfigurasi Environment (`.env`)
Salin `.env.example` menjadi `.env` di server, lalu atur nilai berikut:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN_ANDA
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database_kuat

SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=

ADMIN_EMAIL=admin@domain-anda.com
ADMIN_PASSWORD=password-admin-yang-sangat-kuat
```

- Jalankan `php artisan key:generate` untuk mengisi `APP_KEY`.
- Pastikan `ADMIN_EMAIL` dan `ADMIN_PASSWORD` diisi dengan kredensial yang kuat sebelum menjalankan `db:seed` (`AdminSeeder` akan melempar exception di lingkungan `production` jika `ADMIN_PASSWORD` kosong).

---

## 4. Konfigurasi Proxy & HTTPS
- Atur `APP_URL=https://...` sesuai domain produksi.
- Atur `SESSION_SECURE_COOKIE=true` agar cookie sesi hanya dikirim melalui HTTPS.
- Jika aplikasi berada di belakang reverse proxy / load balancer (Nginx, Cloudflare, ALB, dan sejenisnya), atur `TRUSTED_PROXIES` di `.env` (isi dengan daftar IP proxy dipisah koma, atau `*` jika semua proxy tepercaya; biarkan kosong jika tidak menggunakan proxy).
- Arahkan document root web server ke direktori `public/` dan pastikan sertifikat SSL/TLS aktif.

---

## 5. Konfigurasi Midtrans
Atur variabel berikut pada `.env` server:

```env
MIDTRANS_SERVER_KEY=kunci-server-midtrans-anda
MIDTRANS_CLIENT_KEY=kunci-client-midtrans-anda
MIDTRANS_IS_PRODUCTION=false
```

- Kunci **Sandbox** dan **Production** berbeda dan **hanya boleh disimpan di `.env` server** (jangan pernah di-commit ke repository).
- Masuk ke dashboard Midtrans (**Settings → Configuration**), lalu atur **Payment Notification URL** ke:
  ```text
  https://DOMAIN/api/payments/midtrans/webhook
  ```
- Untuk uji coba awal, gunakan `MIDTRANS_IS_PRODUCTION=false` dan uji pembayaran melalui Midtrans Sandbox Simulator.
- Sebelum mengaktifkan `MIDTRANS_IS_PRODUCTION=true`, pastikan akun bisnis Anda sudah lolos proses verifikasi bisnis dari Midtrans.

---

## 6. Instalasi Dependensi & Build Aset
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

---

## 7. Penyimpanan File & Gambar Produk
- Buat symlink storage (`public/storage` → `storage/app/public`) dan atur izin tulis pada `storage/` serta `bootstrap/cache/` (tautan ini **wajib dibuat ulang di setiap server/komputer**):
  ```bash
  php artisan storage:link
  ```
- **Peringatan Penyimpanan Gambar:** Penyimpanan gambar menggunakan disk `'public'` (`storage/app/public`) + `storage:link` aman digunakan di VPS dengan disk persisten, tetapi file unggahan akan hilang saat redeploy di platform dengan filesystem sementara (*ephemeral*). Pada platform tersebut, gunakan *persistent volume* yang di-mount ke `storage/app/public` atau gunakan penyimpanan objek seperti S3.

---

## 8. Migrasi Database & Seeder
Jalankan migrasi dan seeder:
```bash
php artisan migrate --force
php artisan db:seed --force
```

---

## 9. Optimasi Cache Laravel
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 10. Scheduler (Cron)
Tambahkan cron job pada server (`crontab -e`) agar penjadwal Laravel berjalan setiap menit:
```cron
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```
Scheduler ini menjalankan tugas `orders:expire-pending` setiap 5 menit (`everyFiveMinutes()->withoutOverlapping()`) untuk memeriksa order `pending` yang melewati `expires_at` ke Midtrans dan mengembalikan stok secara aman jika transaksi memang kedaluwarsa.

---

## 11. Konfigurasi Biteship (Cek Tarif JNE — Wajib Sebelum Toko Dibuka)
Kaeggie menggunakan **Biteship** hanya untuk mengecek tarif JNE secara real-time saat checkout. Pengiriman dilakukan **manual di gerai JNE** (tanpa Create Order API dan tanpa resi otomatis).

```env
BITESHIP_API_KEY=kunci-biteship-anda
BITESHIP_BASE_URL=https://api.biteship.com
BITESHIP_ORIGIN_AREA_ID=area-id-asal-anda
BITESHIP_COURIERS=jne
SHIPPING_SEND_DIMENSIONS=false
```

1. **Akun Biteship (Sandbox lalu Live):** Uji menggunakan API key Sandbox terlebih dahulu sebelum beralih ke Live di produksi.
2. **Saldo/Kuota:** Pastikan saldo/kuota API Biteship (khususnya Maps dan Rates) aktif dan mencukupi.
3. **Area ID Asal:** Cari ID area asal pengiriman melalui endpoint `GET /v1/maps/areas?countries=ID&input=<kecamatan atau kode pos>&type=single`, lalu masukkan ke `BITESHIP_ORIGIN_AREA_ID`.
4. **Blokir Checkout Tanpa Key:** Jika `BITESHIP_API_KEY` atau `BITESHIP_ORIGIN_AREA_ID` kosong, checkout otomatis diblokir dengan pesan umum (tidak ada tarif bawaan/cadangan).
5. **Alur Kirim Manual & Evaluasi Selisih Ongkir:** Gunakan filter **Perlu dikirim** di **Manage Orders**, cetak label pengiriman, kirim paket di gerai JNE, lalu input nomor resi, tanggal kirim, dan ongkir sebenarnya pada form **Tandai Dikirim**. Bandingkan selisih ongkir secara berkala di halaman **Laporan Ongkir** (`/admin/orders/shipping-report`).

---

## 12. Backup Database & Folder Unggahan
- Jadwalkan backup rutin untuk **database** (misalnya `mysqldump` harian yang disimpan di luar server).
- Jadwalkan backup rutin untuk folder **`storage/app/public`** yang menyimpan gambar produk yang diunggah admin.

---

## 13. Pemeriksaan Pasca-Deploy
1. Buka `APP_URL` dan pastikan halaman storefront, katalog produk, dan halaman detail produk termuat normal tanpa error.
2. Uji alur autentikasi yang aktif (register, login, logout, dan ubah password dari profil).
3. Uji satu transaksi Midtrans Sandbox secara *end-to-end* (checkout, bayar di simulator Midtrans, dan pastikan status order berubah menjadi `paid` via webhook).
4. Uji fitur ganti metode bayar pada order berstatus `pending`.
5. Uji alur order kedaluwarsa (pastikan command `php artisan orders:expire-pending` mengubah status order kedaluwarsa menjadi `expired` dan mengembalikan stok).
6. Pantau file log di `storage/logs/` untuk memastikan tidak ada error kritis.
