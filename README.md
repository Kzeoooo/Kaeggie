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

## Ongkir JNE per Provinsi
- **Wajib diisi sebelum toko dibuka:** Tidak ada tarif JNE bawaan di lingkungan `production`. Admin **harus** mengisi dan mengaktifkan tarif di menu **Ongkir** (`/admin/shipping/rates`). Jika suatu provinsi belum memiliki tarif aktif, pelanggan di provinsi tersebut tidak dapat melakukan checkout.
- **Sumber tarif:** Periksa tarif resmi di situs web JNE untuk satu kota per provinsi dengan berat 1 kg dari asal pengiriman **Jakarta (Cakung)**, atau minta daftar tarif resmi ke agen JNE.
- **Berat paket & menu Ukuran:** Berat paket jadi (kondisi vakum + kemasan) diambil dari menu **Ukuran** (`/admin/size-presets`), atau dari input manual bila varian tidak memakai preset.
- **Impor CSV:** Gunakan tombol **Unduh Templat CSV** di halaman Tarif Ongkir. Format header yang wajib digunakan:
  ```text
  courier,service,province,city_keyword,rate_per_kg,etd_min_days,etd_max_days,is_active
  JNE,REG,DKI Jakarta,,[TARIF_PER_KG],[ETD_MIN],[ETD_MAKS],1
  JNE,REG,Jawa Barat,[KATA_KUNCI_KOTA],[TARIF_PER_KG],[ETD_MIN],[ETD_MAKS],1
  ```
  Seluruh baris divalidasi terlebih dahulu; jika ada satu baris salah, seluruh berkas akan ditolak.
- **Pengaturan pembulatan & volumetrik:** Atur di menu **Ongkir → Pengaturan**. Saklar **Hitung berat volumetrik** mati secara default (ongkir hanya dihitung dari berat paket aktual). Aktifkan hanya jika tagihan JNE terbukti menggunakan perhitungan volume paket, lalu lengkapi dimensi paket di menu **Ukuran**.
- **Kalibrasi & catatan penting:** Gunakan halaman **Ongkir → Uji Ongkir** untuk membandingkan 3–5 rute dengan fitur Cek Tarif JNE tanpa membuat pesanan. Selisih antara ongkir yang ditagihkan aplikasi dan tagihan aktual JNE menjadi tanggungan toko sampai tarif dikalibrasi; disarankan mencatat 5–10 pengiriman pertama untuk verifikasi.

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
