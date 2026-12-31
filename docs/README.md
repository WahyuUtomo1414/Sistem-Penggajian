# Dokumentasi Sistem Informasi Penggajian

Status: **fitur Task 00–12 selesai dan uji menyeluruh lewat browser pada 24 Desember 2026 lulus.** Uji mencakup T-01 sampai T-22, dua sesi serentak, rerun seeder, tampilan dan PDF. Batas pengujian dicatat di [testing-results.md](testing-results.md) bagian 6.4 dan perbaikannya di [bug-log.md](bug-log.md). Deployment ke hosting belum dilakukan.

## Urutan baca

| Dokumen | Isi |
| --- | --- |
| [prd.md](prd.md) | Tujuan produk, scope, pengguna, dan kriteria keberhasilan |
| [srs.md](srs.md) | Kebutuhan fungsional dan aturan bisnis |
| [database.md](database.md) | Tabel, kolom, relasi, rumus dan snapshot |
| [architecture.md](architecture.md) | Base model, audit, migration trait, layer dan service |
| [permissions.md](permissions.md) | Tiga role dan batas akses sampai tingkat record |
| [filament-resource.md](filament-resource.md) | Struktur Resource, form, table, infolist, dan action per modul |
| [filament-lifecycle-hook.md](filament-lifecycle-hook.md) | Pemanggilan service dari Filament dan penanganan error |
| [filament-custom.md](filament-custom.md) | Tema sidebar putih-merah BMC, branding, dan login bawaan Filament |
| [filament-features.md](filament-features.md) | Dashboard, laporan, PDF slip, dan activity log |
| [seeding.md](seeding.md) | Urutan data awal dan data demonstrasi |
| [testing.md](testing.md) | Skenario penerimaan, hitungan, izin, dan konkurensi |
| [testing-checklist.md](testing-checklist.md) | Daftar 22 skenario, histori cakupan, urutan full flow dan status retest |
| [bug-log.md](bug-log.md) | Temuan review, perbaikan, kendala dan status retest aktual |
| [testing-results.md](testing-results.md) | Hasil aktual pengujian browser per sesi dan batas cakupannya |
| [user-guide.md](user-guide.md) | Panduan singkat untuk Admin, Finance, dan Karyawan |
| [deployment.md](deployment.md) | Panduan deployment, backup, dan pemulihan |
| [implementation.md](implementation.md) | Tahapan pengerjaan dan persiapan menjalankan aplikasi |
| [task/README.md](task/README.md) | Task implementasi per file, dependensi, target file dan kriteria selesai |

## Keputusan inti

- Nama tabel, kolom, class, dan slug berbahasa Inggris. Penjelasan, label UI, validasi, dan PDF berbahasa Indonesia.
- Admin mengelola master/absensi/akun. Finance mengelola payroll. Karyawan melihat slip sendiri yang sudah dibayar.
- Absensi satu rekap per karyawan per bulan. Payroll satu header per bulan dan satu detail per karyawan.
- Status batch: Draft → Disahkan → Dibayar. Disahkan dapat kembali ke Draft sebelum Dibayar, dengan alasan.
- Snapshot menjaga data slip lama dari perubahan master.
- Base model menyatukan audit dan soft delete; bukan tabel bernama basemodel.
- Filament modular, service untuk business logic, Eloquent untuk relasi/cast, enum untuk nilai tetap.
- Kustomisasi visual terbatas pada sidebar, area logo topbar, dan branding BMC; halaman login tetap menggunakan komponen bawaan Filament.
- Pengujian melalui browser saja (manual/black-box atau otomatisasi browser); tanpa unit test/feature test backend.

## Sumber acuan dan prioritas

Jurnal JASIKA 2023 tentang penggajian Laravel menjadi referensi penelitian. Dokumen teknis disesuaikan dari file `.md` langsung di folder `docs` Sanitra, terutama database, arsitektur, Resource, lifecycle hook, dan custom panel. Trait audit dibaca langsung dari `app/Traits/AuditedBySoftDelete.php` Sanitra sesuai permintaan pemilik. Tidak membaca subfolder dokumentasi Sanitra.

Untuk proyek ini, scope di PRD/SRS dan matriks permissions berlaku. Database menjadi acuan schema; architecture menjadi acuan layer dan base model; dokumen Filament mengatur presentasi serta integrasi. Bila ada perbedaan, selaraskan dokumen sebelum implementasi, jangan menyalin fitur bisnis Sanitra yang tidak berkaitan dengan payroll.

Versi API Filament pada contoh Sanitra adalah acuan pola. Versi paket yang terpasang tercatat di [implementation.md](implementation.md) dan `composer.lock`; bila potongan kode di dokumen berbeda dengan kode aplikasi, kode aplikasi yang berlaku.
