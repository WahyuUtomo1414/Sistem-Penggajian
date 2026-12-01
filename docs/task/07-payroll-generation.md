# Task 07 — Generate Batch Payroll

Status: [ ] Belum dikerjakan. Dependensi: 05 dan 06.

## Tujuan dan acuan

Finance dapat memilih bulan dan menghasilkan satu header draft dengan seluruh detail snapshot. Ikuti [srs.md](../srs.md) BR-04–10, [database.md](../database.md), [filament-resource.md §6.4](../filament-resource.md).

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Services/Payroll/GeneratePayrollService.php` | Roster, kelengkapan, snapshot, kalkulasi, total dan log atomik |
| `app/Filament/Resources/TransPayrollHds/TransPayrollHdResource.php` | Resource header Finance |
| `app/Filament/Resources/TransPayrollHds/Pages/` | List, Create, View |
| `app/Filament/Resources/TransPayrollHds/Schemas/` | Form generate dan infolist batch |
| `app/Filament/Resources/TransPayrollHds/Tables/` | Tabel ringkasan dan filter |
| `app/Filament/Resources/TransPayrollHds/RelationManagers/DetailsRelationManager.php` | Tabel detail read-only awal |
| `tests/Feature/GeneratePayrollTest.php` | Generate, snapshot, kelengkapan dan atomic rollback |

## Langkah kerja

1. Otorisasi Finance, normalisasi periode, buka transaction dan lock periode.
2. Tolak periode yang sudah memiliki batch; jika batch terhapus, arahkan ke pemulihan, bukan insert baru.
3. Pilih karyawan aktif, jabatan aktif dan masa kerja penuh. Kasus parsial ditampilkan sebagai belum didukung, jangan diam-diam dianggap gaji penuh.
4. Tolak roster kosong atau satu pun rekap belum lengkap. Tampilkan identitas/periode yang perlu diperbaiki kepada Finance.
5. Generate kode, buat header draft dan detail dengan snapshot master/absensi. Bonus/potongan tambahan awal nol.
6. Kalkulasikan detail melalui PayrollCalculator, jumlahkan header dari hasil simpan, lalu catat log bisnis.
7. Commit dan arahkan ke View; bila satu detail gagal, rollback seluruhnya termasuk log bisnis dan counter dalam transaksi.
8. UI Create hanya periode/catatan; View menyajikan roster, total dan status yang tidak dapat diedit bebas.

## Kriteria selesai

- [ ] Sepuluh karyawan eligible dengan rekap lengkap menghasilkan satu header dan sepuluh detail.
- [ ] Absensi beda bulan tidak masuk; foreign key employee/attendance cocok.
- [ ] Satu rekap kurang membuat seluruh generate gagal tanpa sisa header/detail.
- [ ] Dua request periode sama menghasilkan satu batch; diuji dengan koneksi/request bersamaan pada MySQL.
- [ ] Total header sama dengan detail dan seluruh audit actor benar.
- [ ] Admin/Karyawan tidak dapat membuka atau menjalankan generate.

Di luar task: edit bonus, hitung ulang, persetujuan, dan pembayaran.
