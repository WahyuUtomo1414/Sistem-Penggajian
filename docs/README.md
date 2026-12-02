# Dokumentasi Sistem Informasi Penggajian

Status: **fitur Task 00–12 dan dokumen rilis telah diimplementasikan; perbaikan review sudah ditulis, tetapi regresi browser menyeluruh Task 13 serta kesiapan rilis Task 14 masih pending. Deployment ke hosting belum dilakukan.** Hasil browser terdahulu bukan bukti retest perbaikan terbaru; lihat [bug-log.md](bug-log.md).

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
| [filament-custom.md](filament-custom.md) | Tema sidebar Sanitra; login bawaan Filament |
| [filament-features.md](filament-features.md) | Dashboard, laporan, PDF slip, dan activity log |
| [seeding.md](seeding.md) | Urutan data awal dan data demonstrasi |
| [testing.md](testing.md) | Skenario penerimaan, hitungan, izin, dan konkurensi |
| [testing-checklist.md](testing-checklist.md) | Daftar 22 skenario, histori cakupan, urutan full flow dan status retest |
| [bug-log.md](bug-log.md) | Temuan review, perbaikan, kendala dan status retest aktual |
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
- Kustomisasi visual hanya sidebar; halaman login menggunakan bawaan Filament.
- Pengujian melalui browser saja (manual/black-box atau otomatisasi browser); tanpa unit test/feature test backend.

## Sumber acuan dan prioritas

Jurnal JASIKA 2023 tentang penggajian Laravel menjadi referensi penelitian. Dokumen teknis disesuaikan dari file `.md` langsung di folder `docs` Sanitra, terutama database, arsitektur, Resource, lifecycle hook, dan custom panel. Trait audit dibaca langsung dari `app/Traits/AuditedBySoftDelete.php` Sanitra sesuai permintaan pemilik. Tidak membaca subfolder dokumentasi Sanitra.

Untuk proyek ini, scope di PRD/SRS dan matriks permissions berlaku. Database menjadi acuan schema; architecture menjadi acuan layer dan base model; dokumen Filament mengatur presentasi serta integrasi. Bila ada perbedaan, selaraskan dokumen sebelum implementasi, jangan menyalin fitur bisnis Sanitra yang tidak berkaitan dengan payroll.

Versi API Filament pada contoh Sanitra adalah acuan pola, bukan jaminan versi paket yang sudah terpasang di repo ini. Versi final dan signature API diverifikasi saat instalasi; contoh potongan kode di dokumen bukan kode yang sudah dijalankan.
