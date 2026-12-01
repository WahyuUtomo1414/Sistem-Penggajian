# Task 08 — Komponen Detail dan Hitung Ulang Draft

Status: [ ] Belum dikerjakan. Dependensi: 07.

## Tujuan dan acuan

Finance dapat mengisi bonus/potongan tambahan dan menyegarkan snapshot draft secara eksplisit. Ikuti [filament-resource.md §6.5](../filament-resource.md), [filament-lifecycle-hook.md](../filament-lifecycle-hook.md), BR-08–10.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Services/Payroll/UpdatePayrollDetailService.php` | Input komponen, cek owner/status, hitung detail dan header |
| `app/Services/Payroll/RecalculatePayrollService.php` | Sinkronkan roster/sumber dan pertahankan input Finance |
| `app/Services/Payroll/UpdatePayrollNotesService.php` | Catatan header draft saja |
| `app/Filament/Resources/TransPayrollHds/RelationManagers/DetailsRelationManager.php` | Modal Detail/Ubah Komponen |
| `app/Filament/Resources/TransPayrollHds/Pages/ViewTransPayrollHd.php` | Hitung Ulang dan Ubah Catatan |
| `app/Traits/NotifiesServiceErrors.php` | Pemetaan error modal bila diperlukan |
| `tests/Feature/RecalculatePayrollTest.php` | Perubahan sumber/roster dan input yang dipertahankan |

## Langkah kerja

1. Modal hanya menerima bonus, other_deduction, alasan dan notes; ID owner/snapshot/total berasal server.
2. Service lock periode/header, baca ulang detail dan pastikan benar-benar milik header serta masih draft.
3. Potongan positif wajib alasan, nominal nonnegatif/bulat, net tidak boleh negatif.
4. Simpan hasil kalkulator dan total header dalam satu transaction; dua edit detail tidak boleh kehilangan total.
5. Hitung ulang membaca sumber terkini, mempertahankan input Finance untuk employee yang tetap masuk, dan menyinkronkan roster secara konsisten dengan unique/soft delete.
6. Tampilkan ringkasan karyawan bertambah/keluar serta perubahan hasil untuk diperiksa Finance.
7. Perubahan master/absensi tidak otomatis memodifikasi draft sebelum aksi ini.
8. Tangani kegagalan tanpa menghilangkan input modal atau menampilkan sukses.

## Kriteria selesai

- [ ] Hanya field komponen yang diizinkan berubah; manipulasi detail milik header lain ditolak.
- [ ] Bonus/potongan memperbarui detail serta total header tepat sekali.
- [ ] Recalculate memperbarui snapshot dan mempertahankan input yang semestinya.
- [ ] Roster berubah terlihat pada UI, tidak menyisakan detail ganda atau unique conflict.
- [ ] Approved/paid menolak edit dan recalculate server-side.
- [ ] Dua edit bersamaan diuji; total akhir konsisten.

Di luar task: transisi status dan PDF.
