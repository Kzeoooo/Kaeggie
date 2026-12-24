# Kaeggie Storefront (Laravel)

Platform e-commerce perlengkapan bayi dan anak **Kaeggie** berbasis Laravel 12 dengan manajemen produk bervarian, preset ukuran, kategori, stok, ulasan/rating, pembayaran Midtrans Core API, cek tarif ongkir real-time JNE via Biteship (pengiriman manual di gerai), serta panel admin lengkap.

## Tech Stack
- **Backend**: PHP 8.2+, Laravel 12
- **Frontend**: Blade, Tailwind CSS v3, Alpine.js, Vite, Font Montserrat (self-hosted)
- **Database**: MySQL / SQLite
- **Payment Gateway**: Midtrans Core API (`midtrans/midtrans-php` v2.6.2)
- **Cek Tarif Ongkir**: Biteship Maps & Rates API (khusus cek tarif JNE, via Laravel `Http` facade)
- **Testing**: PHPUnit (`php artisan test`)

## Ringkasan Fitur
- **Autentikasi & Role**: Register, login, logout, konfirmasi password, ubah password, serta pemisahan hak akses `admin` dan `user` (reset password dinonaktifkan di `routes/auth.php`).
- **Storefront User**:
  - Beranda, katalog & pencarian produk, filter kategori, pilihan mata uang tampilan (IDR, USD, EUR, JPY; pembayaran tetap dalam IDR).
  - Halaman detail produk dengan pilihan ukuran/varian reaktif, panduan ukuran, galeri foto per varian, serta rating/ulasan untuk pesanan yang sudah `delivered`.
  - Keranjang (`cart_v2`) berbasis `CartSummary` dengan validasi stok & toast notifikasi *Add to Cart* tanpa reload.
  - Checkout dengan pencarian kecamatan/kode pos otomatis (Biteship Maps), pilihan layanan JNE real-time (Biteship Rates), pembayaran multi-channel Midtrans, ganti metode pembayaran untuk pesanan `pending`, serta pelacakan resi pada halaman riwayat/detail pesanan.
  - Halaman informasi statis (`/kebijakan-privasi`, `/syarat-ketentuan`, `/kontak`) — saat ini berupa *template* yang wajib ditinjau dan diisi pemilik bisnis sebelum rilis.
- **Panel Admin**:
  - Dashboard ringkasan dengan peringatan jika ada preset ukuran aktif yang masih berstatus *Sementara* atau belum memiliki berat paket.
  - **Manage Product**: CRUD produk & varian berbasis **preset ukuran** (atau mode manual), upload foto produk & foto per varian (JPG/PNG/WebP maks. 5 MB, otomatis resize & kompresi).
  - **Ukuran**: kelola preset ukuran (`S`, `M`, `L`, `XL`, `XXL`, dll.) — berat paket jadi, dimensi datar, rekomendasi usia, serta dimensi paket opsional.
  - **Ongkir**: kelola biaya penanganan (`handling_fee`) dan minimal belanja gratis ongkir (`free_shipping_min`).
  - **Manage Orders**: filter status pesanan, filter status pembayaran (`Sudah Dibayar`/`Belum Dibayar`/`Gagal`/`Kedaluwarsa`), filter **Perlu dikirim**, **Cetak Label**, form **Tandai Dikirim** (resi, tanggal kirim, ongkir aktual gerai), dan **Laporan Selisih Ongkir**.
  - **Manage Categories** & **Manage Users**.

## Struktur Folder Singkat
- `app/Http/Controllers/` — Controller storefront, cart, checkout, order, rating, webhook, serta subfolder `Admin/` (`Product`, `Category`, `SizePreset`, `ShippingSetting`, `Order`, `User`)
- `app/Services/` — `MidtransService`, `BiteshipService`, `CartSummary`, `CurrencyService`
- `app/Support/` — `Money` (helper format `Money::idr()`)
- `app/Models/` — `User`, `Category`, `Product`, `ProductVariant`, `SizePreset`, `ShippingSetting`, `Order`, `OrderItem`, `Payment`, `Rating`
- `app/Console/Commands/` — `ExpirePendingOrders` (`orders:expire-pending`)
- `database/migrations/` — Skema tabel `users`, `categories`, `products`, `product_variants`, `size_presets`, `shipping_settings`, `orders`, `order_items`, `payments`, `ratings`
- `resources/views/` — Tampilan Blade berbasis Tailwind CSS v3 & Alpine.js
- `routes/` — `web.php`, `api.php`, `auth.php`, `console.php`
- `tests/Feature/` — Pengujian fitur autentikasi, brand, storefront, varian, preset ukuran, admin, pengiriman manual, `CartSummary`, Biteship, checkout, webhook, dan expire order

## Prasyarat
- PHP 8.2+ (ekstensi standar Laravel + `gd` untuk kompresi gambar)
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
4. Atur kredensial database, Midtrans, dan Biteship di `.env` (pastikan `APP_URL` sama persis dengan alamat yang dibuka di browser, mis. `http://127.0.0.1:8000`).
5. Jalankan migrasi, seeder, dan buat symlink storage publik:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
6. Build aset frontend dan jalankan server lokal:
   ```bash
   npm run build
   php artisan serve
   ```

## Akun Demo & Admin Seeder
Atur variabel berikut di `.env` sebelum menjalankan `AdminSeeder`:
```env
ADMIN_EMAIL=admin@kaeggie.com
ADMIN_PASSWORD=password-admin-kuat
```
Jalankan seeder admin:
```bash
php artisan db:seed --class=AdminSeeder
```
- Di environment `local` / `testing`, jika `ADMIN_EMAIL` atau `ADMIN_PASSWORD` belum diisi, seeder memakai fallback demo (`admin@example.com` / `12345678`).
- `DatabaseSeeder` di `production` hanya menjalankan `AdminSeeder` dan `SizePresetSeeder` (tidak membuat user demo maupun data produk uji).
- **Peringatan Produksi**: Di environment `production`, `AdminSeeder` akan melempar exception jika `ADMIN_PASSWORD` kosong.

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
2. Atur **Payment Notification URL** ke:
   ```text
   https://<domain-atau-ngrok-anda>/api/payments/midtrans/webhook
   ```
3. Untuk pengujian di komputer lokal (`127.0.0.1:8000`):
   - **Dengan ngrok**: jalankan `ngrok http 8000`, lalu tempel URL HTTPS ngrok ke Payment Notification URL di dashboard Midtrans.
   - **Tanpa ngrok**: halaman detail pesanan (`/orders/{id}`) dilengkapi *active status sync* otomatis (polling tiap 4 detik + tombol **Cek Status Pembayaran**) yang langsung memeriksa status ke API Midtrans setelah pembayaran di [Midtrans Sandbox Simulator](https://simulator.sandbox.midtrans.com/).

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
2. Saat siap produksi, beralih ke **API Key Live** (paket Starter sudah cukup untuk tahap awal) dan pastikan saldo/Bitepoints mencukupi.
3. Cari `BITESHIP_ORIGIN_AREA_ID` lokasi asal (mis. gudang Jakarta/Cakung) menggunakan endpoint `GET /v1/maps/areas?countries=ID&input=<nama kecamatan/kode pos>&type=single`.
4. Pastikan berat paket jadi di menu **Ukuran** (`/admin/size-presets`) sudah final (dimensi paket bersifat opsional dan hanya dikirim jika `SHIPPING_SEND_DIMENSIONS=true`).

### Alur Kirim Manual di Gerai JNE
1. Buka menu **Manage Orders** dan aktifkan filter **Perlu dikirim** untuk melihat pesanan yang sudah lunas namun belum dikirim.
2. Klik **Cetak Label** pada detail pesanan untuk mencetak alamat, telepon, isi paket, dan berat.
3. Serahkan paket secara manual ke gerai JNE.
4. Setelah mendapat struk, isi form **Tandai Dikirim** (nomor resi, tanggal kirim, dan ongkir sebenarnya di gerai).
5. Pantau perbandingan ongkir yang ditarik versus ongkir aktual gerai pada halaman **Laporan Ongkir** (`/admin/orders/shipping-report`).

## Penjadwalan Otomatis (Scheduler)
Aplikasi memiliki command `orders:expire-pending` yang dijadwalkan setiap 5 menit (`everyFiveMinutes()->withoutOverlapping()` di `routes/console.php`) untuk mengecek pesanan `pending` yang sudah melewati `expires_at` ke Midtrans dan mengembalikan stok secara idempoten jika memang kedaluwarsa.

Jalankan secara manual bila diperlukan:
```bash
php artisan orders:expire-pending
```

## Pengisian Produk, Ukuran, Varian & Foto (Admin)
1. Pastikan symlink storage publik sudah dibuat agar foto produk dan varian dapat diakses browser (tautan ini **wajib dibuat ulang di setiap server/komputer** setelah clone atau deploy):
   ```bash
   php artisan storage:link
   ```
2. Login sebagai admin lalu buka menu **Ukuran** (`/admin/size-presets`) untuk memfinalkan berat paket jadi (kondisi vakum + kemasan) tiap ukuran.
3. Buka menu **Manage Product** (`/admin/products`) untuk menambah atau mengubah produk beserta foto utama, daftar varian (pilih preset ukuran agar berat/usia terisi otomatis, atau pilih *"Lainnya (isi manual)"*), harga, stok, serta foto opsional per varian (JPG/PNG/WebP maks. 5 MB, otomatis di-resize maks. lebar 1600 px & dikompresi bila ekstensi GD aktif).
4. **Catatan Persistensi Storage:** Foto yang diunggah disimpan pada disk `public` (`storage/app/public`). Pada VPS/hosting dengan disk persisten, file aman tersimpan; namun jika aplikasi di-deploy pada platform dengan filesystem sementara (*ephemeral*), pasang *persistent volume* ke `storage/app/public` atau gunakan penyimpanan objek seperti S3 agar foto tidak hilang saat redeploy.

## Aset brand
Untuk menghasilkan ulang varian logo (`dark`/`light`, `@1x`/`@2x`), favicon, ikon PWA, dan `og-image.png` dari logo master di `public/images/brand/`:
```bash
node scripts/brand-assets.mjs
```
Untuk mengoptimasi gambar dari `resources/brand-src/` ke format WebP dan JPG fallback di `public/images/`:
```bash
node scripts/optimize-images.mjs
```

## Menjalankan Test
```bash
php artisan test
```
*(4 test `PasswordResetTest` berstatus `skipped` karena fitur reset password memang dinonaktifkan di `routes/auth.php`.)*

## Deployment
Lihat [DEPLOY.md](DEPLOY.md) untuk checklist deployment lengkap ke server produksi.

## Sebelum Go-Live
- Ganti isi *template* pada `/kebijakan-privasi`, `/syarat-ketentuan`, dan `/kontak` dengan informasi bisnis asli.
- Perbarui tautan footer yang masih `href="#"` (*Pusat Bantuan*, *Info Pengiriman*, *Garansi & Retur*) bila ingin diaktifkan.
- Pastikan seluruh kunci di `.env` produksi sudah memakai kredensial Live dan tidak ada file `.env` yang ikut ter-commit.

## Screenshot
Letakkan screenshot tampilan storefront, checkout, dan admin dashboard pada folder `docs/` (misalnya `docs/storefront.png`, `docs/checkout.png`, `docs/order-receipt.png`).
