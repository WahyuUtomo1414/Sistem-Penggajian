# Panduan Deployment & Operasional

Status: **panduan tersedia; aplikasi belum dinyatakan siap rilis dan deployment ke server produksi belum dilakukan**. Selesaikan dahulu skenario yang tersisa di [testing-results.md](testing-results.md), lalu gunakan dokumen ini saat aplikasi akan dipublikasikan ke hosting/VPS.

## 1. Prasyarat Server Produksi
- PHP `>= 8.3` dengan ekstensi: `bcmath`, `ctype`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL `8.0+` / `9.x` atau MariaDB. Pengujian selama ini memakai MySQL `9.5.0`; MariaDB **belum diuji**, jadi ulangi alur utama di staging lebih dahulu (gunakan database khusus produksi, terpisah dari database demo/testing).
- Web server Nginx/Apache dengan HTTPS (TLS) aktif dan `document_root` mengarah ke folder `public/`.
- Composer dan Git. Node.js **tidak diperlukan** di server karena hasil build ikut di repositori.
- Izin tulis pada direktori `storage/` dan `bootstrap/cache/`.

## 2. Konfigurasi Environment Produksi (`.env`)
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://domain-anda.example`
- `APP_TIMEZONE=Asia/Jakarta`
- `APP_LOCALE=id`
- `APP_KEY=` diisi lewat `php artisan key:generate` (jangan pernah di-commit ke Git).
- `SESSION_SECURE_COOKIE=true` karena situs diakses lewat HTTPS.
- `DB_CONNECTION=mysql` beserta kredensial database produksi.
- `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD` diisi sementara untuk bootstrap akun Admin pertama, lalu hapus `SEED_ADMIN_PASSWORD` dari `.env` setelah akun bootstrap terbuat.
- **Jangan** menjalankan `DemoPayrollSeeder` di produksi (seeder demo otomatis menolak `APP_ENV=production`).

### Staging dengan data demo
Pakai `APP_ENV=staging`, `APP_DEBUG=false`, dan isi `SEED_DEMO_PASSWORD`. Pada mode ini `php artisan db:seed --force` juga membuat akun dan data demo. Jangan masukkan data perusahaan asli ke staging.

## 3. Siapkan Aset di Laptop
Server hosting bersama umumnya tidak punya Node.js. Jalankan ini di laptop setiap kali tampilan atau paket berubah, lalu commit isi `public/build`, `public/css`, `public/js`, dan `public/fonts`:

```bash
composer install
php artisan filament:assets
npm ci
npm run build
```

Composer harus dijalankan lebih dulu karena tema mengambil CSS dari folder `vendor`.

## 4. Langkah Deploy Awal di Server
Buat `.env` langsung di server, lalu:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=BootstrapUserSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=StatusSeeder --force
php artisan optimize
```

`key:generate` hanya untuk pemasangan pertama. Mengganti `APP_KEY` pada aplikasi yang sudah berjalan membuat semua sesi login keluar.

## 5. Memperbarui Versi
Backup database lebih dahulu (bagian 7), lalu:

```bash
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Sebelum rilis, jalankan `composer audit` dan `npm audit` di laptop.

## 6. Pemeriksaan Pasca-Deploy
1. Buka `https://domain-anda.example/dashboard` — pastikan dialihkan ke `/dashboard/login` tanpa error asset.
2. Pastikan tidak ada file PDF slip di `public/storage` (seluruh PDF dirender privat langsung ke stream response terotorisasi).
3. Verifikasi login akun Admin bootstrap, pembuatan 1 akun Finance, dan pembatasan akses 403 lintas role.
4. Catatan: aplikasi versi awal berjalan sinkron tanpa email/antrean, sehingga belum membutuhkan queue worker maupun cron scheduler khusus.

## 7. Backup & Pemulihan Database (MySQL)
Simpan file backup di lokasi privat di luar direktori `public/` dan di luar repositori Git:

```bash
# Backup harian terkompresi
mysqldump --single-transaction --routines --triggers -u DB_USER -p DB_NAME | gzip > /var/backups/payroll/sistem_penggajian_$(date +%F).sql.gz

# Pemulihan pada database target
gunzip -c /var/backups/payroll/sistem_penggajian_YYYY-MM-DD.sql.gz | mysql -u DB_USER -p DB_NAME
```
