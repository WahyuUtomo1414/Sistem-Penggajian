# Data Awal dan Data Demonstrasi

Status: rencana, belum menjalankan seeder. Acuan [database.md](database.md) dan [permissions.md](permissions.md).

## 1. Urutan

1. Buat akun bootstrap Admin melalui prosedur setup lokal yang aman.
2. Buat tiga role dan permission, lalu assign Admin bootstrap.
3. Pasang actor audit eksplisit ke akun bootstrap.
4. Seed ms_status dari PayrollStatus: payroll/draft, payroll/approved, payroll/paid.
5. Untuk lingkungan demo saja: seed jabatan, karyawan, akun Finance/Karyawan, dan rekap bulanan.
6. Bila perlu contoh batch, panggil service bisnis, bukan mengisi total/status manual.

User tidak mewarisi BaseDomainModel sehingga akun bootstrap dapat dibuat sebelum data domain. Trait audit mengikuti fallback console ID 1 pada acuan Sanitra; cek akun tersebut ada sebelum fallback digunakan. Seeder yang actor-nya tidak ada harus gagal dengan pesan jelas.

## 2. Kontrak seeder

| Seeder usulan | Tanggung jawab |
| --- | --- |
| BootstrapUserSeeder | Akun awal dari input/config lokal aman, tanpa password tetap pada repo |
| RolePermissionSeeder | Permission sesuai matriks, satu role per akun |
| StatusSeeder | Upsert berdasarkan type+code dari enum |
| DemoPayrollSeeder | Data fiktif untuk pengujian/demo, environment lokal/testing saja |

Status/permission dapat diulang tanpa duplikasi. Seeder tidak menghapus data transaksi, tidak mereset sequence yang sudah terpakai, tidak mengubah paid menjadi draft, dan tidak mereset password akun nyata saat rerun. Seeder demo harus menolak environment production.

Jika data soft-deleted memiliki unique key sama, pulihkan dengan actor dan aturan yang benar atau laporkan konflik; jangan membuat duplikasi. Audit/event tidak dinonaktifkan hanya untuk memudahkan seeding.

## 3. Dataset demo minimum

- Dua jabatan dengan standar gaji berbeda.
- Tiga karyawan bergaji penuh: satu tanpa alpa, satu dengan dua alpa, satu dengan izin/sakit.
- Satu akun masing-masing role; akun Karyawan terkait salah satu employee.
- Satu karyawan nonaktif untuk memastikan tidak masuk generate.
- Satu kasus karyawan masuk tengah bulan untuk memastikan batas versi pertama terlihat.
- Satu bulan rekap lengkap dan satu bulan rekap tidak lengkap untuk skenario gagal.

Seluruh identitas/rekening fiktif. Jangan memakai data teman/karyawan nyata tanpa kebutuhan. Kredensial demo disampaikan lewat setup lokal, bukan ditulis pada dokumen publik.

## 4. Menjalankan

Tahap saat ini hanya dokumentasi. Ketika implementasi siap, jalankan migration/seeder pada database development yang sudah dipastikan benar. Jangan memakai migrate:fresh, refresh atau wipe pada database berisi data yang harus dipertahankan. Pisahkan konfigurasi database demo/testing dari data penggunaan nyata.
