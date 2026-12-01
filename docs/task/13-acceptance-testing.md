# Task 13 — Pengujian Penerimaan Menyeluruh

Status: [ ] Belum dikerjakan. Dependensi: 00–12.

## Tujuan dan acuan

Membuktikan alur end-to-end sesuai kebutuhan, memperbaiki kegagalan dan menyediakan catatan nyata untuk skripsi. Semua skenario di [testing.md](../testing.md) menjadi acuan; jangan menulis hasil lulus sebelum dijalankan.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `tests/Unit/PayrollCalculatorTest.php` | Gabungkan hasil hitungan/batas |
| `tests/Feature/` pengujian task sebelumnya | Lengkapi cakupan izin/transaksi/domain |
| `tests/Feature/PayrollConcurrencyTest.php` | Konkurensi dua koneksi/request pada MySQL testing |
| `tests/e2e/` jika memilih otomatisasi browser | Alur tiga role dan kegagalan UI; tooling disesuaikan repo |
| `docs/testing-results.md` | Hasil aktual per skenario, tanggal, environment, bukti, kendala |
| Kode modul yang gagal | Perbaikan yang benar-benar dibutuhkan hasil uji |

## Langkah kerja

1. Pastikan DB testing terpisah dan dataset fiktif; catat versi/runtime/DB yang diuji tanpa rahasia.
2. Jalankan T-01 sampai T-22, hitungan acuan dan alur lengkap Admin → Finance → Karyawan.
3. Uji URL/action langsung, scope PDF/rekap/widget/log dan record terhapus; jangan cukup mengecek menu.
4. Uji dua generate, dua edit detail, save absensi vs approve, perubahan roster/master vs approve, dan dua mark-paid dengan koneksi bersamaan.
5. Simulasikan kegagalan simpan detail agar rollback header/detail/log/total terlihat benar.
6. Periksa mobile/desktop dan PDF dengan data panjang/nominal besar; pastikan default login tidak berubah.
7. Perbaiki kegagalan, ulang hanya tes relevan kemudian alur lintas modul yang terdampak.
8. Catat hasil aktual dan batas cakupan. Pengukuran efisiensi/usability hanya jika benar-benar dilakukan dengan data/responden.

## Kriteria selesai

- [ ] Semua skenario wajib memiliki hasil nyata dan bukti seperlunya.
- [ ] Tidak ada kegagalan hitungan, otorisasi, histori snapshot atau konsistensi status yang belum selesai.
- [ ] Uji konkurensi memakai MySQL dan lebih dari satu koneksi, bukan simulasi berurutan.
- [ ] PDF, UI dan error service diperiksa secara visual.
- [ ] Laporan membedakan lulus, gagal, belum diuji dan keterbatasan; tidak mengklaim efisiensi tanpa pengukuran.

Di luar task: mengarang hasil penelitian atau menjalankan tes terhadap database produksi.
