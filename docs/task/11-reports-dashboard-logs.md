# Task 11 — Laporan, Dashboard dan Pembaca Log

Status: [x] Selesai (terverifikasi lewat browser pada Task 13). Dependensi: 10.

## Tujuan dan acuan

Melengkapi rekap Finance, dashboard sederhana per role dan penelusuran aktivitas. Ikuti [filament-features.md](../filament-features.md), [permissions.md](../permissions.md), FR-13/14.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Filament/Pages/PayrollReport.php` | Filter periode/status dan tabel Finance |
| `resources/views/filament/pages/payroll-report.blade.php` | Wrapper/report view seperlunya |
| `app/Services/Payroll/PayrollReportService.php` | Query/detail/total konsisten untuk layar dan cetak |
| `resources/views/pdf/payroll-report.blade.php` | Rekap cetak sesuai filter/status |
| `app/Http/Controllers/PayrollPdfController.php`, `routes/web.php` | Endpoint cetak rekap Finance |
| `app/Filament/Widgets/{AdminAttendanceOverview,FinancePayrollOverview,EmployeePayslipOverview}.php` | Widget per role |
| `app/Filament/Pages/ActivityLog.php` dan view bila diperlukan | Pembaca log read-only dengan scope domain |
| Service master/user/attendance/payroll terkait | Lengkapi event log yang belum tercatat, bukan menunda log inti sampai task ini |

## Langkah kerja

1. Laporan hanya Finance; default bulan berjalan, filter status eksplisit.
2. Query mengecualikan header/detail soft-deleted dan membaca snapshot.
3. Total tabel/cetak mengikuti filter yang sama; draft/approved bukan pengeluaran aktual paid.
4. Dashboard Admin menampilkan kelengkapan rekap tanpa nominal payroll; Finance ringkasan batch; Karyawan slip paid milik sendiri.
5. Terapkan izin pada widget dan query, jangan hanya menyembunyikan komponen hasil query global.
6. Audit log read-only: Admin master/absensi/akun, Finance payroll; tidak ada payload password/token atau kebocoran nominal melalui log Admin.
7. Periksa N+1, pagination dan empty state; tetap tanpa chart/ekspor kompleks.

## Kriteria selesai

- [ ] Rekap dan PDF menghasilkan total sama untuk filter sama.
- [ ] Status rencana/disahkan/dibayar berlabel jelas.
- [ ] Tidak ada agregat perusahaan pada Page/widget Karyawan.
- [ ] Admin tidak dapat membaca nominal payroll melalui widget/log.
- [ ] Log aksi penting benar-benar tersedia dari transaksi bisnis dan tidak bisa diubah melalui panel.

Di luar task: ekspor Excel, email, analytics historis kompleks.

> Pembaruan: commit `354452a` menambahkan grafik tren sederhana dan tabel ringkas pada dasbor. Kondisi terbaru ada di [filament-features.md](../filament-features.md).
