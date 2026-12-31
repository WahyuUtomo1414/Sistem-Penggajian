# Task 14 — Persiapan Rilis dan Serah Terima

Status: [ ] README, user guide dan deployment guide tersedia; pengujian Task 13 dan setup dari checkout bersih selesai. Deployment ke hosting dan uji MariaDB belum dilakukan. Dependensi: 13.

## Tujuan dan acuan

Menyiapkan aplikasi yang sudah lolos uji untuk demo/penggunaan, beserta panduan menjalankan dan backup. Task ini menyiapkan rilis; bukan izin otomatis melakukan deployment ke hosting. Ikuti [implementation.md](../implementation.md).

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `README.md` repo | Instalasi/jalankan lokal yang cocok dengan kode aktual |
| `.env.example` | Nama konfigurasi tanpa nilai rahasia |
| `docs/deployment.md` | Langkah hosting, build, migration, pemeriksaan dan pemulihan |
| `docs/user-guide.md` | Alur singkat tiga role untuk operator/mahasiswa |
| `docs/implementation.md` | Status aktual paket, environment dan fitur |
| `docs/README.md`, `docs/task/README.md` dan task terkait | Indeks dan checklist yang benar-benar selesai |

Dokumen deployment/user-guide dibuat pada tahap ini setelah cara menjalankan aktual diketahui; jangan menulis perintah seolah sudah diuji sebelum diverifikasi.

## Langkah kerja

1. Pastikan hasil task 13 tersedia dan masalah kritis selesai.
2. Dokumentasikan setup dari checkout bersih, dependency, asset build, migration dan seeding aman; pisahkan demo dari data nyata.
3. Periksa environment target: APP_DEBUG false, HTTPS hosting, APP_KEY, locale/timezone, DB benar, storage/cache writable dan akun awal aman.
4. Siapkan backup/restore yang sesuai DB target; simpan backup di lokasi privat, bukan public atau repo.
5. Pastikan PDF tetap privat dan tidak ada kredensial/identitas nyata di commit, log demo atau bukti skripsi.
6. Tulis panduan Admin melengkapi absensi, Finance generate sampai paid, Karyawan unduh slip, serta cara menangani sumber berubah dan draft terhapus.
7. Catat fitur yang sengaja belum didukung dan kebijakan gaji yang benar-benar dipakai.
8. Jika deployment diminta kemudian, verifikasi lingkungan dan jalankan prosedur sesuai otorisasi task aktif; jangan deploy hanya karena checklist ini ada.

## Kriteria selesai

- [x] Setup lokal sesuai kode aktual dapat diikuti dari awal.
- [ ] Panduan pengguna cukup untuk menjalankan satu periode demo tanpa penjelasan kode.
- [ ] Backup/pemulihan dan pemeriksaan hosting terdokumentasi dengan batas yang jelas.
- [ ] Tidak ada data rahasia di file yang dibagikan.
- [ ] Checklist/status dokumen sesuai hasil nyata; deployment belum dilakukan dilaporkan sebagai belum dilakukan.

Di luar task: publikasi otomatis, transfer data perusahaan tanpa instruksi dan penambahan fitur baru.
