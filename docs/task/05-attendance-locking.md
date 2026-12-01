# Task 05 — Sequence, Lock Periode dan Rekap Absensi

Status: [x] Selesai (uji lock periode dengan payroll dan konkurensi lintas-sesi dilanjutkan setelah UI payroll Task 07–09 tersedia). Dependensi: 04.

## Tujuan dan acuan

Membuat rekap absensi bulanan dan penguncian periode yang akan dipakai bersama oleh payroll. Ikuti [architecture.md §6](../architecture.md), [database.md](../database.md), [filament-resource.md §6.3](../filament-resource.md).

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Services/Shared/GenerateCodeService.php` | JOB/EMP tanpa reset dan PAY/YY/MM/urutan |
| `app/Services/Shared/PayrollPeriodLockService.php` | Lock baris PAY/tahun/bulan tanpa selalu menaikkan counter |
| `app/Services/Attendance/SaveAttendanceService.php` | Create/edit dengan validasi rekap dan lock |
| `app/Services/Attendance/DeleteAttendanceService.php` | Soft delete jika belum approved/paid |
| `app/Services/Attendance/RestoreAttendanceService.php` | Restore tanpa menabrak unique/lock |
| `app/Filament/Resources/TransAttendances/` | Resource, Pages, Schemas dan Tables |

## Langkah kerja

1. Normalisasi periode ke tanggal pertama bulan; UI memilih bulan/tahun, bukan tanggal bebas.
2. Buat sequence dengan unique prefix/year/month dan penanganan balapan insert pertama yang aman; gunakan retry terbatas.
3. Implementasi lock periode dalam transaksi caller agar tetap ditahan sampai commit; jangan mengunci lalu langsung melepas sebelum mutasi.
4. Save/Delete/Restore absensi memakai lock periode, kemudian membaca header/status terkait jika ada.
5. Validasi satu employee/period, hari kerja 1–31, komponen 0–31, total sama dengan hari kerja.
6. Employee/periode record yang sudah dibuat tidak dapat diganti; koreksi pasangan mengikuti aturan hapus/pulihkan.
7. Resource menampilkan rekap, filter periode/karyawan, indikator terkunci, audit, dan izin read-only Finance.
8. Log perubahan rekap tanpa membocorkan nominal payroll ke Admin.

## Kriteria selesai

- [ ] Dua penyimpanan pasangan employee/period sama tidak membuat duplikasi.
- [ ] Jumlah hari salah dan perubahan pasangan existing ditolak server-side.
- [ ] Rekap sumber approved/paid tidak dapat diubah/dihapus, termasuk request langsung.
- [ ] Record soft-deleted dipulihkan, bukan disalin dengan unique key sama.
- [ ] Setelah UI payroll tersedia, jalankan generate dan simpan absensi hampir bersamaan lewat dua sesi browser ketika header belum ada; catat hasil dan batas verifikasi timing.
- [ ] Nomor PAY mengikuti bulan payroll, bukan bulan saat tombol diklik.

Di luar task: pembuatan batch payroll dan perhitungan nominal gaji.
