# Tahapan Implementasi dan Persiapan Operasional

Status: fitur dan dokumen operasional telah dibuat. Perbaikan review sedang dituntaskan; pengujian ulang browser menyeluruh belum dapat dijalankan pada lingkungan sesi ini. Lihat [README.md](README.md) dan [bug-log.md](bug-log.md).

## 1. Inventaris awal

Status aktual (Task 00 selesai):
- Runtime lokal: PHP 8.4.16 (`/opt/homebrew/opt/php@8.4/bin/php`), Composer 2.9.3, MySQL 9.5.0 (`sistem_penggajian`).
- Paket terpasang (verifikasi `composer.lock`):
  - `laravel/framework` `v13.44.1`
  - `filament/filament` `v5.12.3` (`livewire/livewire` `v4.4.10`)
  - `spatie/laravel-permission` `v8.5.2`
  - `spatie/laravel-activitylog` `v5.1.6`
  - `barryvdh/laravel-dompdf` `v3.1.2`
  - `laravel/boost` `v2.11.1` (dev)
- Panel Filament `dashboard` (`/dashboard`) menggunakan login standar bawaan Filament, locale `id`, timezone `Asia/Jakarta`, tanpa registrasi publik.
- Jalankan aplikasi lokal: `/opt/homebrew/opt/php@8.4/bin/php artisan serve --port=8000` lalu buka `http://127.0.0.1:8000/dashboard`.

## 2. Urutan pekerjaan

| Tahap | Pekerjaan | Hasil yang dapat ditinjau |
| --- | --- | --- |
| 1 | Cocokkan asumsi kebijakan di PRD dengan objek penelitian | Scope dan rumus disepakati |
| 2 | Verifikasi versi PHP/Laravel, pilih Filament dan paket kompatibel | Dependency dan panel login standar siap |
| 3 | Base model, trait migration/audit, enum, migration domain | Struktur sesuai database.md |
| 4 | Role/policy, bootstrap actor, status dan data awal | Tiga role memiliki akses yang benar |
| 5 | Resource jabatan/karyawan/akun, service dan Resource absensi | Master dan rekap dapat dikelola |
| 6 | Sequence/lock periode, kalkulator dan generate batch | Draft serta snapshot konsisten |
| 7 | Komponen detail, hitung ulang, approve/reopen/paid | Alur Finance lengkap |
| 8 | Page pribadi, PDF slip, laporan, log dan widget ringkas | Alur Karyawan/Finance lengkap |
| 9 | Tema sidebar dan pemeriksaan responsif | Sidebar sesuai acuan, login default |
| 10 | Uji fungsional, izin, hitungan, konkurensi dan PDF | Hasil nyata dicatat; kegagalan diperbaiki |

Jangan membangun semua resource sekaligus sebelum pola satu master dan satu transaksi disepakati. Tidak perlu menambah fitur di luar PRD untuk menyelesaikan tahap ini.

## 3. Persiapan lingkungan

- Verifikasi PHP/Composer/Node dan versi dependency dari lockfile.
- Konfigurasi app name, URL, locale Indonesia, timezone Asia/Jakarta, koneksi DB, session dan storage melalui environment.
- MySQL menjadi target verifikasi final. SQLite lokal hanya untuk alur dasar bila diperlukan.
- APP_KEY dibuat untuk lingkungan bersangkutan; tidak dimasukkan ke git/dokumen.
- Default login bawaan panel diaktifkan; akun hanya dibuat Admin/setup, tanpa registrasi publik.
- Setelah paket panel/theme dipilih, jalankan build asset sesuai script proyek dan verifikasi theme termuat.

Tidak menulis password DB, akun awal, SMTP atau rahasia lain ke docs. Paket spesifik dipasang saat implementasi setelah kompatibilitas diperiksa, bukan menyalin nomor versi Sanitra begitu saja.

## 4. Migration dan data

Urutan domain mengikuti database.md; data awal mengikuti seeding.md. Pastikan target DB dan backup sebelum perubahan schema pada lingkungan berisi data. Hindari destructive reset pada data nyata. Perubahan users.employee_id dibuat setelah tabel employee tersedia sehingga FK tidak melingkar pada urutan create.

Log/activity tabel paket mengikuti migration vendor yang dipublikasikan dengan benar. Tidak mengedit file vendor untuk menyelaraskan schema.

## 5. Persiapan rilis sederhana

Sebelum dipakai: set debug off, HTTPS pada hosting, direktori storage/cache dapat ditulis, build asset selesai, migration pada DB yang benar, akun awal aman, backup tersedia dan akses tiap role diperiksa. Tidak ada file PDF privat yang dihubungkan melalui storage public.

Tidak membutuhkan queue worker atau scheduler khusus selama seluruh fitur versi pertama sinkron dan tanpa email. Jika nanti menambah proses latar belakang, perbarui kontrak audit actor dan prosedur operasional terlebih dahulu.

## 6. Kebijakan pengujian

Pengujian hanya melalui browser sesuai keputusan pemilik. Jangan menambah/menjalankan unit test, feature test backend, PHPUnit, Pest atau `php artisan test`. Bandingkan hitungan dengan acuan manual lewat UI/PDF; verifikasi tiga role dengan sesi browser terpisah. Lihat [testing.md](testing.md). Dependency/test bawaan tidak perlu dihapus.

## 7. Definisi selesai

Seluruh FR/BR yang diterapkan memiliki hasil uji tercatat; nominal dan snapshot benar; izin dan PDF privat teruji; tidak ada hardcoded credential; sidebar sesuai scope; dokumentasi diperbarui menjadi status aktual. Jangan menandai tahap selesai hanya karena Resource sudah bisa dibuka atau migration berhasil.
