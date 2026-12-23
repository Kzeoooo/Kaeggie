# Kaeggie Storefront (Laravel)

Platform e-commerce perlengkapan bayi dan anak **Kaeggie** (*Magic Pillow*, *Hugging Pillow* dengan *silicone teether*, dan *Coloring Bolster*) berbasis Laravel 12 dengan manajemen produk, kategori, stok, ulasan/rating, order, serta integrasi pembayaran Midtrans Core API.

## Tech Stack
- **Backend**: PHP 8.2, Laravel 12
- **Frontend**: Blade, Tailwind CSS v3, Alpine.js, Vite
- **Database**: MySQL / SQLite
- **Payment Gateway**: Midtrans Core API (`midtrans/midtrans-php` v2.6.2)
- **Testing**: PHPUnit (`php artisan test`)

## Ringkasan Fitur
- **Autentikasi & Role**: Register, login, logout, konfirmasi password, serta pemisahan hak akses `admin` dan `user`.
- **Storefront User**: Beranda, katalog & pencarian produk, detail produk + rating/ulasan, kategori, pemilihan mata uang (IDR, USD, EUR, JPY), keranjang dengan validasi stok, checkout multi-channel, dan riwayat pesanan.
- **Panel Admin**: Dashboard ringkasan, CRUD Produk (termasuk stok) & Kategori, daftar pengguna, serta manajemen status pesanan.

## Struktur Folder Singkat
- `app/Http/Controllers/` — Controller storefront, cart, checkout, order, rating, webhook, serta subfolder `Admin/`
- `app/Services/` — `MidtransService` (charge, status sync, verifikasi signature) & `CurrencyService`
- `app/Models/` — `User`, `Category`, `Product`, `Order`, `OrderItem`, `Payment`, `Rating`
- `database/migrations/` — Skema terstruktur per tabel (`users`, `categories`, `products`, `orders`, `order_items`, `ratings`, `payments`)
- `resources/views/` — Tampilan Blade berbasis Tailwind CSS v3
- `routes/` — `web.php`, `api.php`, `auth.php`
- `tests/Feature/` — Pengujian fitur autentikasi, storefront, admin, rating, checkout, dan webhook Midtrans

## Prasyarat
- PHP 8.2+
- Composer
- Node.js 20+ & npm
- Database (MySQL / SQLite)

## Instalasi Lokal
1. Clone repository dan masuk ke direktori proyek:
   ```bash
   git clone <repo-url>
   cd Kaeggie
   ```
2. Instal dependensi PHP dan frontend:
   ```bash
   composer install
   npm install
   ```
3. Salin file environment dan generate application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Atur kredensial database dan Midtrans di `.env`, lalu jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```
5. Build aset frontend dan jalankan server lokal:
   ```bash
   npm run build
   php artisan serve
   ```

## Akun Demo & Admin Seeder
Atur variabel berikut di `.env` sebelum menjalankan `AdminSeeder`:
```env
ADMIN_EMAIL=admin@kaeggie.com
ADMIN_PASSWORD=123456789
```
Jalankan seeder admin:
```bash
php artisan db:seed --class=AdminSeeder
```
- Di environment `local` / `testing`, jika `ADMIN_EMAIL` atau `ADMIN_PASSWORD` belum diisi, seeder memakai fallback demo (`admin@example.com` / `12345678`).
- **Peringatan Produksi**: Jangan pernah menggunakan password default di lingkungan produksi. Di environment `production`, `AdminSeeder` akan melempar exception jika `ADMIN_PASSWORD` kosong.

## Pembayaran (Midtrans)
Integrasi pembayaran menggunakan **Midtrans Core API** melalui `App\Services\MidtransService`.

### Konfigurasi `.env`
```env
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_IS_PRODUCTION=false
```

### Metode Pembayaran yang Didukung (`MidtransService::SUPPORTED_METHODS`)
- `qris` — QRIS Dinamis
- `bca_va` — BCA Virtual Account
- `bni_va` — BNI Virtual Account
- `bri_va` — BRI Virtual Account
- `mandiri_bill` — Mandiri Bill Payment (`echannel`)

### Pengaturan Webhook & Uji Coba Sandbox
1. Masuk ke **Midtrans Dashboard (Sandbox)** → **Settings** → **Configuration**.
2. Atur **Payment Notification URL** ke endpoint webhook aplikasi Anda:
   ```text
   https://<domain-atau-ngrok-anda>/api/payments/midtrans/webhook
   ```
3. Untuk pengujian di komputer lokal (`127.0.0.1:8000`):
   - **Dengan ngrok**: jalankan `ngrok http 8000`, lalu tempel URL HTTPS ngrok ke Payment Notification URL di dashboard Midtrans.
   - **Tanpa ngrok**: halaman detail pesanan (`/orders/{id}`) sudah dilengkapi *active status sync* otomatis (polling tiap 4 detik + tombol **Cek Status Pembayaran**) yang langsung memeriksa status ke API Midtrans setelah Anda membayar di [Midtrans Sandbox Simulator](https://simulator.sandbox.midtrans.com/).

## Pengiriman & Ongkir JNE (Biteship — Cek Tarif Saja)
Kaeggie menggunakan **Biteship Rates & Maps API** secara real-time khusus untuk **cek tarif JNE** dari asal pengiriman (tidak menggunakan Create Order API dan tanpa resi otomatis). Pengiriman paket dilakukan **secara manual di gerai JNE**.

### Variabel `.env` Biteship
```env
BITESHIP_API_KEY=
BITESHIP_BASE_URL=https://api.biteship.com
BITESHIP_ORIGIN_AREA_ID=
BITESHIP_COURIERS=jne
SHIPPING_SEND_DIMENSIONS=false
```
- **Penting:** Jika `BITESHIP_API_KEY` atau `BITESHIP_ORIGIN_AREA_ID` kosong, halaman checkout otomatis memblokir pemesanan dengan pesan umum (tidak ada tarif cadangan atau tarif bawaan).

### Langkah Persiapan Akun Biteship
1. Daftar akun di Biteship, lalu gunakan **API Key Sandbox** terlebih dahulu untuk pengujian.
2. Setelah siap produksi, aktifkan **API Key Live** dan pastikan saldo/kuota API Maps & Rates pada akun Biteship mencukupi.
3. Cari `BITESHIP_ORIGIN_AREA_ID` lokasi asal (mis. gudang Jakarta/Cakung) menggunakan endpoint `GET /v1/maps/areas?countries=ID&input=<nama kecamatan/kode pos>&type=single`.
4. Pastikan berat paket jadi di menu **Ukuran** (`/admin/size-presets`) sudah benar (dimensi paket bersifat opsional dan hanya dikirim jika `SHIPPING_SEND_DIMENSIONS=true`).

### Alur Kirim Manual di Gerai JNE
1. Buka menu **Manage Orders** dan aktifkan filter **Perlu dikirim** untuk melihat pesanan yang sudah lunas namun belum dikirim.
2. Klik **Cetak Label** pada detail pesanan untuk mencetak alamat, telepon, isi paket, dan berat.
3. Serahkan paket secara manual ke gerai JNE.
4. Setelah mendapat struk, isi form **Tandai Dikirim** (nomor resi, tanggal kirim, dan ongkir sebenarnya di gerai).
5. Pantau perbandingan ongkir yang ditarik versus ongkir aktual gerai pada halaman **Laporan Ongkir** (`/admin/orders/shipping-report`).

## Menjalankan Test
```bash
php artisan test
```

## Pengisian Produk, Varian & Foto (Admin)
1. Pastikan symlink storage publik sudah dibuat agar foto produk dan varian dapat diakses browser (tautan ini **wajib dibuat ulang di setiap server/komputer** setelah clone atau deploy):
   ```bash
   php artisan storage:link
   ```
2. Login sebagai admin lalu buka menu **Manage Product** (`/admin/products`) untuk menambah atau mengubah produk beserta foto utama, daftar varian (ukuran, harga, stok, berat paket jadi dalam gram, dan dimensi paket vakum P x L x T dalam cm), serta foto opsional per varian.
3. **Catatan Persistensi Storage:** Foto yang diunggah disimpan pada disk `public` (`storage/app/public`). Pada VPS dengan disk persisten, file aman tersimpan; namun jika aplikasi di-deploy pada platform dengan filesystem sementara (*ephemeral*), pasang *persistent volume* ke `storage/app/public` atau gunakan penyimpanan objek seperti S3 agar foto tidak hilang saat redeploy.

## Aset brand
Untuk menghasilkan ulang varian logo (`dark`/`light`, `@1x`/`@2x`), favicon, ikon PWA, dan `og-image.png` dari logo master di `public/images/brand/`:
```bash
node scripts/brand-assets.mjs
```
Untuk mengoptimasi gambar dari `resources/brand-src/` ke format WebP dan JPG fallback di `public/images/`:
```bash
node scripts/optimize-images.mjs
```

## Deployment
Lihat [DEPLOY.md](DEPLOY.md) untuk checklist deployment ke server produksi.

## Status Proyek
Aplikasi dalam tahap pengembangan aktif (*pre-release*). Skema migrasi telah dikonsolidasikan satu file per tabel; jika Anda memperbarui dari database lama, jalankan `php artisan migrate:fresh --seed`.

## Screenshot
Letakkan screenshot tampilan storefront, checkout, dan admin dashboard pada folder `docs/` (misalnya `docs/storefront.png`, `docs/checkout.png`, `docs/order-receipt.png`).
