# Daftar Task Implementasi Penggajian

Status: **Task 00–13 selesai dan dokumen operasional tersedia. Task 14 belum ditutup karena deployment ke hosting dan uji MariaDB belum dilakukan.** Lihat [hasil pengujian](../testing-results.md) dan [catatan bug](../bug-log.md). Deployment produksi belum dilakukan.

Kerjakan berurutan. Satu file task menjelaskan satu paket pekerjaan yang bisa ditinjau. Path file di setiap task relatif terhadap root repo `sistem penggajian`; nama migration memakai timestamp yang ditetapkan saat dibuat.

## Urutan dan dependensi

| Status | Task | Dependensi | Hasil utama |
| --- | --- | --- | --- |
| [x] | [00 — Setup dan panel](00-setup-panel.md) | — | Dependency kompatibel, login Filament standar |
| [x] | [01 — Base model dan audit](01-base-model-audit.md) | 00 | Pewarisan domain, trait audit dan migration |
| [x] | [02 — Schema dan model domain](02-database-models.md) | 01 | Migration, relasi, enum dan constraint |
| [x] | [03 — Role, policy dan seeder](03-permissions-seeding.md) | 02 | Tiga role, batas record, data awal |
| [x] | [04 — Master dan akun](04-master-resources.md) | 03 | Resource jabatan/karyawan/pengguna |
| [x] | [05 — Sequence, lock dan absensi](05-attendance-locking.md) | 04 | Rekap bulanan yang menjaga periode terkunci |
| [x] | [06 — Kalkulator gaji](06-payroll-calculator.md) | 02 | Hitungan murni tanpa float |
| [x] | [07 — Generate payroll](07-payroll-generation.md) | 05, 06 | Batch draft dan snapshot seluruh karyawan |
| [x] | [08 — Detail dan hitung ulang](08-payroll-details-recalculation.md) | 07 | Edit bonus/potongan dan sinkronisasi draft |
| [x] | [09 — Pengesahan dan pembayaran](09-payroll-status-lifecycle.md) | 08 | Approved, reopen, paid, hapus/pulihkan draft |
| [x] | [10 — Slip pribadi dan PDF](10-personal-payslips-pdf.md) | 09 | Slip privat dan unduhan terotorisasi |
| [x] | [11 — Laporan, dashboard dan log](11-reports-dashboard-logs.md) | 10 | Rekap, widget scoped, pembaca audit log |
| [x] | [12 — Tema sidebar](12-sidebar-theme.md) | 11 | Tema sidebar (awalnya hijau, kini putih-merah BMC), login tetap bawaan |
| [x] | [13 — Penerimaan menyeluruh](13-acceptance-testing.md) | 00–12 | T-01 sampai T-22 dan uji dua sesi lulus; batasnya tercatat |
| [ ] | [14 — Persiapan rilis](14-release-readiness.md) | 13 | Setup dari checkout bersih lulus; hosting dan MariaDB belum diuji |

Dependensi adalah urutan pengerjaan, bukan instruksi memakai beberapa agent. Pengujian tiap task dilakukan melalui browser ketika UI pendukung tersedia; task fondasi yang belum mempunyai UI diverifikasi secara bertahap setelah Resource tersedia. Task 13 menggabungkan hasil dan menguji alur lintas modul. Tidak membuat/menjalankan unit test atau feature test backend.

## Aturan penggunaan

1. Baca [PRD](../prd.md), [SRS](../srs.md), [database](../database.md), dan acuan yang disebut pada task sebelum mengubah kode.
2. Baca AGENTS.md yang berlaku. Saat bootstrap mengubah instruksi, baca ulang sebelum melanjutkan.
3. Jangan menganggap task ini izin menjalankan deployment, destructive reset database, atau mengisi data nyata. Pastikan target lingkungan dan lingkup pekerjaan aktif.
4. Gunakan data fiktif dan database testing terpisah; jangan mencetak `.env`, password atau token.
5. Gunakan browser saja untuk pengujian; tidak menjalankan PHPUnit, Pest atau `php artisan test`. Selesaikan kriteria penerimaan dan catat hasil verifikasi. Jangan menandai task selesai hanya karena file sudah dibuat.
6. Jika keputusan produk berubah, perbarui dokumen induk dan task terdampak sebelum implementasi.

## Format laporan setelah task

- File yang dibuat/diubah dan perilaku yang dihasilkan.
- Verifikasi yang benar-benar dijalankan beserta hasilnya.
- Migration/seeder yang belum dijalankan, jika ada.
- Kendala atau asumsi yang belum terjawab.
- Status checklist pada file task dan indeks ini setelah seluruh kriteria terpenuhi.

Dokumen hasil pengujian atau operasional baru dibuat ketika ada hasil nyata. Folder task ini tidak menggantikan spesifikasi induk.
