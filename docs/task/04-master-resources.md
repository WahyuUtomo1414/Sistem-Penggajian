# Task 04 — Resource Master dan Pengguna

Status: [ ] Belum dikerjakan. Dependensi: 03.

## Tujuan dan acuan

Membuat pengelolaan jabatan, karyawan dan akun yang siap dipakai untuk payroll. Ikuti [filament-resource.md §3–6](../filament-resource.md), [permissions.md](../permissions.md), dan [filament-lifecycle-hook.md](../filament-lifecycle-hook.md).

## File yang dibuat/diubah

| Path | Tanggung jawab |
| --- | --- |
| `app/Filament/Resources/MsPositions/` | Resource, Pages List/Create/View/Edit, Schemas Form/Infolist, Tables |
| `app/Filament/Resources/MsEmployees/` | Struktur modular yang sama untuk karyawan |
| `app/Filament/Resources/Users/` | Resource, Pages List/Create/Edit, schema form/table |
| `app/Services/User/SaveUserService.php` | Akun, role tunggal, actor log, guard Admin terakhir |
| `app/Services/Shared/GenerateCodeService.php` | Kode master awal; diselesaikan untuk PAY/period pada task 05 |
| `app/Services/Master/SavePositionService.php`, `SaveEmployeeService.php` | Save master dan generator kode dalam satu transaksi |
| `app/Traits/NotifiesServiceErrors.php` | Error bisnis/validasi dari service ke UI |
| `lang/id/validation.php` | Pesan dan nama atribut Indonesia |
| `tests/Feature/MasterManagementTest.php` | Validasi dan izin pengelolaan master/akun |

## Langkah kerja

1. Implementasikan pola modular Resource; label Indonesia, slug Inggris, section full width dan isi dua kolom responsif.
2. Buat form master tepat sesuai database.md. Kode otomatis dibuat dalam transaksi penyimpanan; jangan generate saat form dibuka.
3. Jabatan/karyawan yang sudah dipakai tidak boleh dihapus; gunakan nonaktif. Jangan expose ForceDelete atau bulk mutation umum.
4. Finance hanya List/View master; actor audit tampil tanpa membuka resource User.
5. User form memiliki satu role, employee_id sesuai role, password edit opsional dan status aktif.
6. SaveUserService memverifikasi email/employee unique, hash password, syncRoles, catat role berubah dan jaga Admin aktif terakhir secara transaksional.
7. Tangani ValidationException pada field dan DomainException sebagai notifikasi; jangan sukses palsu saat save gagal.

## Kriteria selesai

- [ ] Admin dapat menyiapkan master dan akun; Finance read-only; Karyawan ditolak.
- [ ] Data uang negatif/pecahan, tanggal masa kerja salah, email/employee duplikat ditolak.
- [ ] Child model mengisi audit otomatis dan nominal tampil sebagai Rupiah.
- [ ] Tidak dapat menonaktifkan/mengubah role Admin aktif terakhir.
- [ ] Password kosong saat edit tidak mengganti password; hash tidak tampil/log.
- [ ] Generate kode master aman dari duplikasi dua request.

Di luar task: absensi, payroll dan tema sidebar.
