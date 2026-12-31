# Sistem Informasi Penggajian

Aplikasi web **Sistem Informasi Penggajian** berbasis **Laravel 13** dan **Filament v5** untuk pengelolaan penggajian bulanan satu perusahaan dengan 3 peran pengguna (**Admin**, **Finance**, dan **Karyawan**).

## Fitur Utama
- **Satu Panel Filament (`/dashboard`)** dengan login bawaan Filament, halaman profil akun, branding PT Bintang Mandiri Cendrawasih, dan sidebar putih dengan aksen merah BMC (`#dc2626`).
- **3 Role Tetap (`spatie/laravel-permission`)** tanpa *super-admin bypass*:
  - **Admin**: kelola `Jabatan`, `Karyawan`, `Pengguna`, `Rekap Absensi`, dan `Riwayat Aktivitas` domain Admin.
  - **Finance**: baca master/absensi, kelola `Penggajian` (*Generate Draft → Ubah Komponen / Hitung Ulang → Sahkan → Kembalikan ke Draft / Tandai Dibayar*), `Laporan Penggajian` (+ Cetak Rekap PDF), `Riwayat Aktivitas` payroll, serta `Slip Gaji Saya` jika akun terhubung karyawan.
  - **Karyawan**: akses pribadi `Slip Gaji Saya` untuk melihat dan mengunduh PDF slip gaji sendiri yang sudah berstatus **Dibayar**.
- **Snapshot & Konsistensi Data**: setiap slip menyimpan snapshot identitas, jabatan, standar gaji, dan absensi saat batch dibuat/dihitung ulang; kalkulasi murni integer Rupiah tanpa `float` (`PayrollCalculator`); penguncian periode (`PayrollPeriodLockService`) di dalam transaksi MySQL; serta audit otomatis (`AuditedBySoftDelete`) dan `activity_log`.
- **Dasbor per role**: kelengkapan absensi untuk Admin, ringkasan dan tren batch untuk Finance, serta slip terbaru untuk Karyawan.

## Status Pengujian
Pengujian dilakukan lewat browser. Uji menyeluruh 24 Desember 2026 mencakup T-01 sampai T-22, dua sesi serentak, rerun seeder, tampilan dan PDF. Semua lulus setelah sebelas temuan diperbaiki. Rincian dan batasnya ada di [Hasil Pengujian](docs/testing-results.md) bagian 6.

## Prasyarat Lingkungan
- PHP `>= 8.3` (teruji di PHP `8.4.16` dengan ekstensi `bcmath`, `intl`, `pdo_mysql`, `mbstring`, `gd`, `dom`, `xml`, `zip`)
- Composer `2.x`
- MySQL `8.x` / `9.x` (teruji di MySQL `9.5.0`)
- Node.js & npm (untuk build tema sidebar Vite)

## Instalasi Lokal
```bash
cp .env.example .env
composer install
php artisan key:generate
```

Sesuaikan koneksi MySQL dan variabel seeder lokal pada `.env` (jangan commit `.env` ke Git):
- `DB_CONNECTION=mysql`, `DB_DATABASE=sistem_penggajian`, `DB_USERNAME`, `DB_PASSWORD`
- `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`, `SEED_DEMO_PASSWORD`

Jalankan build asset, migration, dan seeder:
```bash
npm install
npm run build
php artisan migrate
php artisan db:seed
```

Jalankan server lokal (gunakan binary PHP `>= 8.3`, contoh di macOS Homebrew):
```bash
/opt/homebrew/opt/php@8.4/bin/php artisan serve --port=8099
```
Buka `http://127.0.0.1:8099/dashboard`.

## Dokumentasi Lengkap
- [Indeks Dokumentasi](docs/README.md)
- [Panduan Pengguna (3 Role)](docs/user-guide.md)
- [Panduan Deployment & Backup](docs/deployment.md)
- [Hasil Pengujian Penerimaan (Browser)](docs/testing-results.md)
- [Daftar Task Implementasi](docs/task/README.md)
