# Task 03 — Role, Policy dan Data Awal

Status: [~] Terimplementasi & seeder idempotent lulus di MySQL (verifikasi akses 3 role lewat browser pada Task 04–05). Dependensi: 02.

## Tujuan

Menerapkan Admin, Finance dan Karyawan dengan akses sesuai matriks, serta data awal tanpa kredensial tetap pada repo.

## Acuan

[permissions.md](../permissions.md), [seeding.md](../seeding.md), FR-01/02, BR-16/17/21.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Models/User.php` | HasRoles, employee relation, canAccessPanel |
| `app/Policies/{User,MsPosition,MsEmployee,TransAttendance,TransPayrollHd,TransPayrollDt}Policy.php` | CRUD, scope record, action bisnis |
| `database/seeders/BootstrapUserSeeder.php` | Akun awal lewat input/config aman |
| `database/seeders/RolePermissionSeeder.php` | Matriks izin tetap dan role |
| `database/seeders/StatusSeeder.php` | Tiga status payroll dari enum |
| `database/seeders/DemoUserSeeder.php` | Sepuluh akun contoh sesuai task 02, FK employee, role tunggal, password lokal |
| `database/seeders/DemoPayrollSeeder.php` | Data fiktif development/testing |
| `database/seeders/DatabaseSeeder.php` | Urutan bootstrap, role, actor, status, demo opsional |
| `config/permission.php`, konfigurasi Shield/activitylog bila dibutuhkan | Guard dan integrasi paket |
| `database/migrations/` migration paket yang dipublikasikan | Tabel role/permission/activity log |

## Langkah kerja

1. Buat enum role sebagai sumber nilai, satu role bisnis per akun.
2. Map izin CRUD dan aksi bisnis sesuai permissions.md; jangan memberi super admin bypass pada Admin.
3. Role employee wajib employee_id valid dan user aktif untuk akses panel. Finance memiliki akses pribadi hanya jika terhubung employee.
4. Policy detail/PDF harus membatasi own employee dan paid; halaman global payroll hanya Finance.
5. Seed akun bootstrap lebih dulu, lalu actor eksplisit untuk data domain. Jangan hardcode password di repo.
6. Seeder status upsert type/code, permission idempotent; jangan reset password, transaksi atau sequence saat rerun.
7. Demo seeder menolak production dan menggunakan dataset tepat 10 karyawan serta dua periode November/Desember 2026 pada [task 02](02-database-models.md). Tahap ini menyiapkan master/akun/20 rekap; dua batch payroll baru dilengkapi lewat service setelah task 07–09 tersedia. Jangan menambah dependency melingkar atau menulis hasil payroll manual.
8. Catat perubahan role/status akun pada log; cegah penghilangan Admin aktif terakhir pada service/UI pengelolaan akun task 04.
9. Buat DemoUserSeeder sesuai task 02: gunakan kembali bootstrap Admin, buat sembilan user tambahan setelah employee/role tersedia, verifikasi akun existing tanpa reset password/role. Password lokal wajib, di-hash dan tidak dicetak. Gunakan SaveUserService setelah service task 04 tersedia.

## Verifikasi dan kriteria selesai

- [ ] Izin matriks diuji lewat browser dengan sesi tiap role, URL langsung dan action; bukan hanya visibilitas menu.
- [ ] Admin tidak dapat mutasi payroll; Finance tidak dapat assign role.
- [ ] Karyawan tidak dapat mengakses record milik orang lain.
- [ ] Seeder dapat diulang tanpa duplikasi dan tanpa mengubah data final.
- [ ] Akun bootstrap/actor audit valid; tidak ada password/token di diff atau output laporan.
- [ ] Dataset user tepat 10 akun: 1 Admin, 1 Finance, 8 Karyawan, terhubung employee yang benar tanpa mengandalkan ID urut.

## Di luar task

Editor permission bebas, public registration dan resource transaksi lengkap.
