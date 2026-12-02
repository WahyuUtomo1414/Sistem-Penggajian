# Hasil Pengujian Penerimaan (Browser-Only)

## Status pengujian ulang setelah review

Perbaikan BUG-01 sampai BUG-04 sedang dituntaskan pada 2 Desember 2026; lihat [bug-log.md](bug-log.md). **Seluruh hasil Lulus di bawah adalah hasil sesi sebelumnya, bukan hasil retest kode yang baru diperbaiki.**

Full flow T-01–T-22, visual/PDF dan konkurensi dua sesi perlu dijalankan ulang. Laporan sesi terdahulu belum mencatat hasil eksplisit T-02, T-03, T-06, T-07, T-08, T-10, T-13 dan T-17. Ketiadaan catatan tidak dianggap lulus maupun otomatis gagal.

Pada sesi perbaikan ini, browser belum dapat dipakai karena server lokal ditolak membuka port, launch Chromium lokal gagal, dan browser bawaan tidak tersedia. Tidak ada skenario baru yang ditandai Lulus. Lint PHP dan Pint hanya pemeriksaan kode, bukan pengujian perilaku aplikasi.

---

Tanggal pengujian: **2 Desember 2026**
Lingkungan: PHP `8.4.16`, Laravel `13.44.1`, Filament `5.12.3`, MySQL `9.5.0` (`sistem_penggajian`), server lokal `http://127.0.0.1:8099`.
Strategi: Pengujian dilakukan **hanya melalui browser** terhadap 3 akun demo fiktif (`alya@example.test`, `bima@example.test`, `citra@example.test`), tanpa unit test / feature test backend (`phpunit` / `artisan test`), sesuai kebijakan [testing.md](testing.md).

## 1. Ringkasan Hasil Skenario

| Area / Acuan | Skenario Diuji | Hasil Aktual | Status |
| --- | --- | --- | --- |
| T-01 (FR-01) | Akses anonim `/dashboard` & login 3 role | Anonim dialihkan ke `/dashboard/login` tanpa link registrasi; Admin, Finance, dan Karyawan masuk sesuai hak masing-masing | Lulus |
| T-04 / T-05 (BR-01–03) | Simpan absensi jumlah hari tidak cocok & duplikat `(employee, period)` | Ditolak dengan pesan validasi Indonesia (`Jumlah kehadiran (10 hari) harus sama dengan hari kerja (23 hari)` dan `Rekap absensi untuk karyawan dan periode ini sudah tersedia`) | Lulus |
| T-09 (FR-08 / BR-07–08) | Modal `Ubah Komponen`: potongan positif tanpa alasan & total potongan melebihi gaji kotor | Keduanya ditolak server-side dengan notifikasi bahaya (`Validasi komponen gagal`), modal tetap terbuka, data demo tidak berubah | Lulus |
| T-11 (FR-09 / BR-11) | Rekap absensi periode `November 2026` (`paid`) | Seluruh 10 baris bertanda `Terkunci`, tombol `Ubah`/`Hapus` tidak tampil, akses langsung `/dashboard/attendance/1/edit` dibalas HTTP `403` | Lulus |
| T-12 (FR-10 / BR-12) | `Sahkan Penggajian` → `Kembalikan ke Draft` dengan alasan | Status berubah `Draft` → `Disahkan` → `Draft`, `Disahkan Oleh` kembali `—`, alasan tercatat pada catatan & `Riwayat Aktivitas` | Lulus |
| T-14 (BR-13) | Halaman detail batch `paid` (`PAY/26/11/0001`) | Tidak ada tombol mutasi (`Hitung Ulang`, `Ubah Komponen`, `Sahkan`, `Kembalikan`, `Hapus`); hanya `Cetak Rekap`, `Detail`, dan `Unduh Slip` | Lulus |
| T-15 / T-16 (FR-12 / BR-17) | Karyawan (`EMP0003`) akses `Slip Gaji Saya`, PDF sendiri, PDF rekan kerja, dan PDF draft sendiri | Hanya 1 slip `paid` (`PAY/26/11/0001-EMP0003`, `Rp2.720.000`) tampil & PDF terunduh (`application/pdf`); PDF rekan kerja (`/dashboard/payslips/1/pdf`) dan PDF draft sendiri (`/dashboard/payslips/13/pdf`) dibalas HTTP `403` | Lulus |
| T-18 (BR-19) | `Hapus Draft` → filter `Draft Terhapus` → `Pulihkan` | Batch `PAY/26/12/0001` dipulihkan sebagai `Draft` dengan seluruh 10 detail utuh tanpa duplikasi | Lulus |
| T-19 (FR-14 / BR-21) | Kolom audit & `Riwayat Aktivitas` scoped per role | Audit `Dibuat Oleh` tampil otomatis; Finance melihat log `Penggajian` beserta ringkasan properti; Admin melihat log `Pengguna`/`Master`/`Absensi` tanpa log `Penggajian` | Lulus |
| T-20 (FR-13) | `Laporan Penggajian` filter `November 2026` & `Desember 2026` + cetak PDF | November menampilkan `Dibayar (Pengeluaran Aktual)` `Rp29.750.000`, Desember menampilkan `Draft (Rencana — Belum Disahkan)` `Rp29.825.000`; endpoint PDF mengembalikan `application/pdf` | Lulus |
| T-21 (FR-02) | Nonaktifkan Admin aktif terakhir (`alya@example.test`) | Ditolak dengan notifikasi `Tidak dapat menonaktifkan atau mengubah peran Admin aktif terakhir.` | Lulus |
| T-22 (Permissions) | Akses silang URL langsung 3 role | Admin ditolak `403` pada `/payrolls`, `/payroll-report`, `/my-payslips`; Finance ditolak `403` pada `/users` & `/attendance/create`; Karyawan ditolak `403` pada seluruh resource Admin/Finance | Lulus |
| Visual & Tema (Task 12) | Login bawaan + sidebar `#052e16` desktop & mobile (~390px) | Login tetap gaya bawaan Filament (light mode), sidebar berwarna `#052e16` teks putih dengan aksen aktif amber `#f59e0b`, drawer mobile berfungsi normal, 0 console error | Lulus |

## 2. Verifikasi Hitungan Dataset Demo

- **November 2026 (`PAY/26/11/0001`, `paid`, 10 karyawan)**: Gaji Kotor `Rp30.100.000`, Potongan `Rp350.000`, Gaji Bersih **`Rp29.750.000`** (`EMP0003`: **`Rp2.720.000`**).
- **Desember 2026 (`PAY/26/12/0001`, `draft`, 10 karyawan)**: Gaji Kotor `Rp30.050.000`, Potongan `Rp225.000`, Gaji Bersih **`Rp29.825.000`** (`EMP0003`: **`Rp2.860.000`**).

## 3. Temuan Saat Uji dan Perbaikan

1. **Tombol `Ubah Komponen` tidak muncul pada halaman View batch draft**: Filament menandai `RelationManager` sebagai read-only di `ViewRecord`. Diperbaiki dengan `isReadOnly(): bool { return false; }` di `DetailsRelationManager` sambil mempertahankan guard status `draft` dan policy `updateDetail`.
2. **Infolist belum langsung menyegarkan status setelah aksi**: Diperbaiki pada `ViewTransPayrollHd::refreshPayrollHeader()` agar melakukan navigasi ulang ke halaman View.
3. **Kolom `Ringkasan Detail` pada `ActivityLog` menampilkan `—, —, —`**: Diperbaiki dengan membaca `$record->properties->toArray()` melalui `state(...)`.
4. **Pesan `ValidationException` di modal `Ubah Komponen` tidak muncul**: Diperbaiki dengan menangkap `ValidationException` di `DetailsRelationManager` lalu mengirim notifikasi bahaya (`Validasi komponen gagal`) dan `throw new Halt`.

Seluruh perbaikan di atas telah diuji ulang lewat browser dan berstatus **Lulus**.

## 4. Batas Cakupan Pengujian

- **Konkurensi dua sesi bersamaan (race condition)**: Mekanisme lock periode (`PayrollPeriodLockService` via `lockForUpdate()` pada `sys_code_sequence`) dan constraint unique MySQL telah diterapkan di seluruh service, namun simulasi klik serentak pada milidetik yang sama oleh dua sesi browser paralel belum dieksekusi dalam sesi otomatis tunggal ini.
- **Klaim efisiensi waktu / kepuasan pengguna**: Tidak diklaim karena belum dilakukan pengukuran lapangan terhadap responden.
