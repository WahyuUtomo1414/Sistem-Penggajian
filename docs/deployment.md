# Panduan Deployment & Operasional

Status: **panduan tersedia; aplikasi belum dinyatakan siap rilis dan deployment ke server produksi belum dilakukan**. Selesaikan dahulu skenario yang tersisa di [testing-results.md](testing-results.md), lalu gunakan dokumen ini saat aplikasi akan dipublikasikan ke hosting/VPS.

## 1. Prasyarat Server Produksi
- PHP `>= 8.3` dengan ekstensi: `bcmath`, `ctype`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL `8.0+` / `9.x` (gunakan database khusus produksi, terpisah dari database demo/testing).
- Web server Nginx/Apache dengan HTTPS (TLS) aktif dan `document_root` mengarah ke folder `public/`.
- Izin tulis pada direktori `storage/` dan `bootstrap/cache/`.

## 2. Konfigurasi Environment Produksi (`.env`)
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://domain-anda.example`
- `APP_TIMEZONE=Asia/Jakarta`
- `APP_LOCALE=id`
- `APP_KEY=` diisi lewat `php artisan key:generate` (jangan pernah di-commit ke Git).
- `DB_CONNECTION=mysql` beserta kredensial database produksi.
- `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD` diisi sementara untuk bootstrap akun Admin pertama, lalu hapus `SEED_ADMIN_PASSWORD` dari `.env` setelah akun bootstrap terbuat.
- **Jangan** menjalankan `DemoPayrollSeeder` di produksi (seeder demo otomatis menolak `APP_ENV=production`).

## 3. Langkah Deploy Awal
```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --class=BootstrapUserSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=StatusSeeder --force
php artisan optimize
```

## 4. Pemeriksaan Pasca-Deploy
1. Buka `https://domain-anda.example/dashboard` — pastikan dialihkan ke `/dashboard/login` tanpa error asset.
2. Pastikan tidak ada file PDF slip di `public/storage` (seluruh PDF dirender privat langsung ke stream response terotorisasi).
3. Verifikasi login akun Admin bootstrap, pembuatan 1 akun Finance, dan pembatasan akses 403 lintas role.
4. Catatan: aplikasi versi awal berjalan sinkron tanpa email/antrean, sehingga belum membutuhkan queue worker maupun cron scheduler khusus.

## 5. Backup & Pemulihan Database (MySQL)
Simpan file backup di lokasi privat di luar direktori `public/` dan di luar repositori Git:

```bash
# Backup harian terkompresi
mysqldump --single-transaction --routines --triggers -u DB_USER -p DB_NAME | gzip > /var/backups/payroll/sistem_penggajian_$(date +%F).sql.gz

# Pemulihan pada database target
gunzip -c /var/backups/payroll/sistem_penggajian_YYYY-MM-DD.sql.gz | mysql -u DB_USER -p DB_NAME
```
