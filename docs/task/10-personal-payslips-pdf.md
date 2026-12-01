# Task 10 — Slip Pribadi dan PDF

Status: [ ] Belum dikerjakan. Dependensi: 09.

## Tujuan dan acuan

Karyawan dapat melihat/mengunduh slip sendiri yang paid, dan Finance dapat mencetak slip sesuai haknya. Ikuti [filament-features.md §2](../filament-features.md), [permissions.md](../permissions.md), FR-12 dan BR-15/17.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Filament/Pages/MyPayslips.php` | Query pribadi, filter periode, Detail/Unduh |
| `resources/views/filament/pages/my-payslips.blade.php` | Wrapper Page bila diperlukan versi Filament |
| `app/Http/Controllers/PayrollPdfController.php` | Auth, policy dan response PDF privat |
| `app/Services/Payroll/PayrollPdfDataService.php` | Data snapshot terformat untuk renderer, tanpa menghitung ulang |
| `resources/views/pdf/payslip.blade.php` | Layout slip beserta penanda status |
| `resources/views/pdf/partials/` | Header/footer bersama bila diperlukan |
| `routes/web.php` | Route terautentikasi unduh/cetak |
| `app/Policies/TransPayrollDtPolicy.php` | Ownership/status untuk akses pribadi dan global Finance |
| `tests/Feature/PayslipAccessTest.php` | URL langsung, status, pemilik, soft delete |

## Langkah kerja

1. MyPayslips membaca employee_id akun login dan detail aktif dengan header aktif paid sebelum filter/pagination/agregat.
2. Detail tidak menawarkan pemilih karyawan; pencarian tidak boleh menjangkau milik orang lain.
3. Endpoint PDF memeriksa ulang actor aktif, izin/ownership dan status. Jangan mengandalkan tombol Page.
4. Finance dapat unduh semua slip sesuai izin; draft/approved diberi penanda belum final yang jelas.
5. Gunakan snapshot nama, jabatan, rekap, komponen dan hasil; master yang berubah tidak mengubah slip lama.
6. Render PDF secara privat, nama file tersanitasi, tidak memakai storage public atau link publik permanen.
7. Tampilkan empty state dan format periode/nominal Indonesia.

## Kriteria selesai

- [ ] Karyawan melihat slip sendiri paid saja; Finance pribadi mengikuti pembatasan yang sama.
- [ ] ID milik orang lain, draft/approved, header/detail terhapus ditolak pada jalur pribadi.
- [ ] Finance global tetap dapat mencetak status yang diizinkan dengan label benar.
- [ ] PDF tidak terpotong pada nama/catatan panjang dan nominal besar.
- [ ] Ubah master setelah paid tidak mengubah PDF histori.
- [ ] Tidak ada berkas PDF sensitif di public storage.

Di luar task: email slip, tanda tangan digital dan integrasi pembayaran.
