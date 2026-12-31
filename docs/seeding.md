# Data Awal dan Data Demonstrasi

Status: seeder telah diimplementasikan. Rerun seeder pada 24 Desember 2026 tidak mengubah data yang sudah ada. Acuan [database.md](database.md) dan [permissions.md](permissions.md).

Catatan perbaikan review 2 Desember 2026: DemoPayrollSeeder mengunci periode sebelum memeriksa rekap; periode approved/paid dan rekap existing dilewati. Rekap baru pada periode terbuka dibuat melalui SaveAttendanceService. Master terhapus tidak dipulihkan diam-diam. Seeder memulihkan actor autentikasi pemanggil dalam finally. Lihat [bug-log.md](bug-log.md) untuk status verifikasi aktual.

## 1. Urutan

1. Buat akun bootstrap Admin melalui prosedur setup lokal yang aman.
2. Buat tiga role dan permission, lalu assign Admin bootstrap.
3. Pasang actor audit eksplisit ke akun bootstrap.
4. Seed ms_status dari PayrollStatus: payroll/draft, payroll/approved, payroll/paid.
5. Untuk lingkungan demo saja: seed jabatan, karyawan, akun Finance/Karyawan, dan rekap bulanan.
6. Bila perlu contoh batch, panggil service bisnis, bukan mengisi total/status manual.

User tidak mewarisi BaseDomainModel sehingga akun bootstrap dapat dibuat sebelum data domain. Trait audit mengikuti fallback console ID 1 pada acuan Sanitra; cek akun tersebut ada sebelum fallback digunakan. Seeder yang actor-nya tidak ada harus gagal dengan pesan jelas.

## 2. Kontrak seeder

| Seeder | Tanggung jawab |
| --- | --- |
| BootstrapUserSeeder | Akun awal dari input/config lokal aman, tanpa password tetap pada repo |
| RolePermissionSeeder | Permission sesuai matriks, satu role per akun |
| StatusSeeder | Upsert berdasarkan type+code dari enum |
| DemoUserSeeder | Sepuluh akun terhubung employee sesuai task 02; bootstrap Admin digunakan kembali |
| DemoPayrollSeeder | Data fiktif untuk pengujian/demo, environment lokal/testing saja |

Status/permission dapat diulang tanpa duplikasi. Seeder tidak menghapus data transaksi, tidak mereset sequence yang sudah terpakai, tidak mengubah paid menjadi draft, dan tidak mereset password akun nyata saat rerun. Seeder demo harus menolak environment production.

Jika data soft-deleted memiliki unique key sama, pulihkan dengan actor dan aturan yang benar atau laporkan konflik; jangan membuat duplikasi. Audit/event tidak dinonaktifkan hanya untuk memudahkan seeding.

## 3. Dataset demo minimum

Dataset utama mengikuti [contoh lengkap pada task 02](task/02-database-models.md):

- Tiga jabatan dan tepat 10 karyawan aktif bergaji penuh.
- Sepuluh akun: 1 Admin, 1 Finance, 8 Karyawan; bootstrap Admin digunakan kembali.
- Tujuh periode: Juni sampai Desember 2026, masing-masing 10 rekap lengkap (total 70).
- Setelah service payroll tersedia, tujuh batch dengan masing-masing 10 detail: Juni sampai November paid, Desember draft.
- Variasi hadir, izin, sakit, alpa, bonus dan potongan tambahan sesuai tabel task 02.
- Riwayat Juni sampai Oktober ada di konstanta `HISTORY`. Waktu input, pengesahan, dan pembayarannya dimundurkan ke akhir bulan terkait. Total net berurutan: Rp29.780.000, Rp29.735.000, Rp29.940.000, Rp29.820.000, Rp29.905.000.
- Total net November Rp29.750.000 dan Desember Rp29.825.000 sebagai acuan verifikasi.

Kasus negatif seperti karyawan nonaktif/masuk tengah bulan, absensi tidak lengkap, atau nominal tidak valid dibuat di fixture testing terpisah. Tidak menambah karyawan kesebelas atau merusak periode lengkap pada dataset utama. Master/akun/rekap disiapkan pada task 03; batch payroll dilengkapi setelah task 07–09, tanpa mem-bypass service.

Seluruh identitas, kontak, dan rekening fiktif tetapi ditulis realistis dan lengkap. Jangan memakai data teman/karyawan nyata tanpa kebutuhan. Kredensial demo disampaikan lewat setup lokal, bukan ditulis pada dokumen publik.

## 4. Menjalankan

Jalankan migration/seeder pada database development yang sudah dipastikan benar. Jangan memakai migrate:fresh, refresh atau wipe pada database berisi data yang harus dipertahankan. Pisahkan konfigurasi database demo/testing dari data penggunaan nyata.
