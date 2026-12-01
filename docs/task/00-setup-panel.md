# Task 00 — Setup Dependency dan Panel

Status: [x] Selesai (verifikasi browser lulus). Dependensi: tidak ada.

## Tujuan

Menyiapkan fondasi aplikasi dan satu panel Filament dengan login bawaan, tanpa mengimplementasikan domain payroll dulu.

## Acuan

[implementation.md](../implementation.md), [architecture.md](../architecture.md), [filament-custom.md](../filament-custom.md), AGENTS.md repo.

## File yang dibuat/diubah

| Path | Tanggung jawab |
| --- | --- |
| `AGENTS.md` | Baca ulang jika installer Boost menghasilkan panduan baru |
| `composer.json`, `composer.lock` | Dependency dan versi kompatibel |
| `app/Providers/Filament/DashboardPanelProvider.php` | Panel dashboard, path dashboard, login standar |
| `bootstrap/providers.php` | Registrasi provider sesuai installer |
| `app/Models/User.php` | Kontrak akses panel; jangan membuka akses publik tanpa aturan |
| `config/app.php`, `.env.example` | Contoh locale/timezone/nama aplikasi tanpa rahasia |
| `package.json`, lockfile frontend, `vite.config.js` | Hanya jika diperlukan instalasi/build Filament |
| `docs/implementation.md` | Catat versi aktual dan cara menjalankan |

## Langkah kerja

1. Inventaris PHP, Composer, Laravel dan frontend yang ada; jangan mengganti versi tanpa alasan kompatibilitas.
2. Lakukan bootstrap Boost sesuai AGENTS.md sebelum perubahan aplikasi, lalu baca ulang panduan hasil installer.
3. Periksa dokumentasi resmi versi Filament dan paket pendukung; pilih Filament, Permission/Shield, activity log dan renderer PDF yang kompatibel. Catat paket yang benar-benar dipasang.
4. Buat satu panel dashboard, login bawaan dan nama aplikasi sendiri. Jangan membuat custom Login class/view.
5. Konfigurasi Indonesia dan Asia/Jakarta; jangan memasukkan kredensial environment ke repo.
6. Jangan mengaktifkan pendaftaran publik. Tahap ini boleh menguji login dengan akun development terkontrol, tetapi akses tiga role baru selesai pada task 03.
7. Pastikan perubahan installer dan lockfile ditinjau; jangan menyalin fitur Sanitra lain.

## Verifikasi dan kriteria selesai

- [x] Dependency resolve dan aplikasi bisa boot pada lingkungan development.
- [x] Panel serta halaman login standar tampil, asset tidak error.
- [x] Tidak ada kredensial atau file `.env` yang masuk commit.
- [x] Versi aktual dan prosedur lokal dicatat; akses panel tidak terbuka untuk pengunjung anonim.
- [x] Tidak ada migration domain atau data nyata yang diubah tanpa konteks implementasi yang jelas.

## Di luar task

Tema sidebar, resource bisnis, seeder demo, dan deployment.
