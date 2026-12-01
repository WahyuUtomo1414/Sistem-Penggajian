# Task 09 — Pengesahan, Pembayaran, Hapus dan Pulihkan Draft

Status: [ ] Belum dikerjakan. Dependensi: 08.

## Tujuan dan acuan

Melengkapi Draft → Disahkan → Dibayar, pembukaan kembali sebelum paid, serta pengelolaan draft terhapus. Ikuti [srs.md §2–3](../srs.md), [architecture.md §6](../architecture.md), [filament-resource.md §6.4](../filament-resource.md).

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Services/Payroll/ApprovePayrollService.php` | Verifikasi roster/snapshot/total lalu sahkan |
| `app/Services/Payroll/ReturnPayrollToDraftService.php` | Alasan, metadata reset, buka sumber absensi |
| `app/Services/Payroll/MarkPayrollPaidService.php` | Tanggal aktual dan metadata pembayaran |
| `app/Services/Payroll/DeletePayrollService.php` | Soft delete header/detail draft atomik |
| `app/Services/Payroll/RestorePayrollService.php` | Pulihkan batch yang sama dan cek sumber |
| `app/Filament/Resources/TransPayrollHds/Pages/ViewTransPayrollHd.php` | Action, konfirmasi dan modal |
| `app/Filament/Resources/TransPayrollHds/Tables/TransPayrollHdsTable.php` | Badge, filter status/recycle bin draft |
| `tests/Feature/PayrollLifecycleTest.php` | Transisi, locking, metadata dan restore |

## Langkah kerja

1. Setiap action memeriksa izin sebelum service dan kembali memverifikasinya server-side bersama status terkini.
2. Approve lock periode/header/sumber, verifikasi roster dan seluruh snapshot terhadap sumber. Jika usang, minta recalculate, jangan diam-diam mengubah nominal.
3. Setelah approved, detail dan sumber absensi terkunci. Metadata approved berasal actor/waktu sistem.
4. Return-to-draft wajib alasan, belum paid; kosongkan metadata approved dan catat event/reason. Pembukaan ini kembali mengizinkan koreksi absensi.
5. Mark paid wajib tanggal pembayaran valid, tidak masa depan atau sebelum tanggal approved; simpan paid_by/at dan payment_date.
6. Paid final: tidak bisa reopen/edit/delete dan request ulang tidak mengganti metadata pembayaran.
7. Hapus draft dengan soft delete header/detail bersama. Restore header yang sama dan himpunan detailnya, lalu periksa sumber; unique key tidak diakali lewat deleted_at.
8. Semua event bisnis masuk activity log transaksi yang sama. Tidak ada bulk approve/payment/force delete UI.

## Kriteria selesai

- [ ] Semua transisi valid berhasil; setiap transisi tidak valid ditolak.
- [ ] Sumber usang, termasuk perubahan roster/masa kerja, mencegah approval.
- [ ] Save absensi bersamaan dengan approval tidak menyisakan sumber berubah di balik snapshot approved.
- [ ] Draft terhapus dipulihkan tanpa header/detail duplikat.
- [ ] Return reason dan actor tercatat; paid tidak dapat diubah ulang.
- [ ] Error tidak meneruskan lifecycle Filament menjadi save/redirect sukses.

Di luar task: transfer bank otomatis, approval pemilik dan pembayaran parsial.
