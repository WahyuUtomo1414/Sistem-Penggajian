# Task 13 — Pengujian Penerimaan Menyeluruh

Status: [ ] Pengujian ulang full flow dan konkurensi browser pending setelah perbaikan review. Hasil terdahulu tetap dicatat di `docs/testing-results.md`; kendala terbaru di `docs/bug-log.md`. Dependensi: 00–12.

## Tujuan dan acuan

Membuktikan alur end-to-end sesuai kebutuhan, memperbaiki kegagalan dan menyediakan catatan nyata untuk skripsi. Pengujian hanya melalui browser (manual/black-box atau otomatisasi browser bila diperlukan), tanpa unit test/feature test backend. Semua skenario di [testing.md](../testing.md) menjadi acuan; jangan menulis hasil lulus sebelum dijalankan.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `docs/testing-results.md` | Hasil aktual per skenario, tanggal, environment, bukti, kendala |
| Kode modul yang gagal | Perbaikan yang benar-benar dibutuhkan hasil uji |

## Langkah kerja

1. Pastikan DB testing terpisah dan dataset fiktif; catat versi/runtime/DB yang diuji tanpa rahasia.
2. Jalankan T-01 sampai T-22, hitungan acuan dan alur lengkap Admin → Finance → Karyawan.
3. Uji URL/action langsung, scope PDF/rekap/widget/log dan record terhapus; jangan cukup mengecek menu.
4. Uji dua generate, dua edit detail, save absensi vs approve, perubahan roster/master vs approve, dan dua mark-paid melalui dua sesi browser yang menjalankan aksi hampir bersamaan; catat keterbatasan timing.
5. Periksa keadaan batch setelah kegagalan yang dapat dipicu secara wajar lewat UI. Jangan membuat endpoint error atau mengubah source untuk memaksa rollback; aspek internal yang tidak dapat diamati dicatat belum terverifikasi.
6. Periksa mobile/desktop dan PDF dengan data panjang/nominal besar; pastikan default login tidak berubah.
7. Perbaiki kegagalan, ulang hanya tes relevan kemudian alur lintas modul yang terdampak.
8. Catat hasil aktual dan batas cakupan. Pengukuran efisiensi/usability hanya jika benar-benar dilakukan dengan data/responden.

## Kriteria selesai

- [ ] Semua skenario wajib memiliki hasil nyata dan bukti seperlunya.
- [ ] Tidak ada kegagalan hitungan, otorisasi, histori snapshot atau konsistensi status yang belum selesai.
- [ ] Percobaan konkurensi memakai dua sesi browser pada aplikasi MySQL; hasil berurutan tidak diklaim membuktikan lock. Jika request tidak bertepatan, batas tersebut dicatat.
- [ ] PDF, UI dan error service diperiksa secara visual.
- [ ] Laporan membedakan lulus, gagal, belum diuji dan keterbatasan; tidak mengklaim efisiensi tanpa pengukuran.

Di luar task: mengarang hasil penelitian atau menjalankan tes terhadap database produksi.
