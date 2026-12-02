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


---

## 5. Hasil Pengujian Ulang Browser — Commit `6b15998` (2 Desember 2026)

Pengujian ulang dilakukan pada `http://127.0.0.1:8099/dashboard` (PHP `8.4.16`, Laravel `13.44.1`, Filament `5.12.3`, MySQL `9.5.0`) mencakup branding **PT Bintang Mandiri Cendrawasih**, perbaikan `45c5b8b` (BUG-01/02/03), redirect guest PDF, serta skenario checklist yang sebelumnya belum tercakup.

| ID / Variasi | Role | Langkah & Input | Hasil Aktual | Status |
| --- | --- | --- | --- | --- |
| Branding & Guest PDF | Anonim / Finance | Buka `/dashboard/payslips/1/pdf` tanpa login; cek `/dashboard/login`, favicon, dan sidebar `/dashboard` | Guest dialihkan ke `/dashboard/login` (HTTP 200, tanpa 500); favicon `bmc-favicon.png` (200); login menampilkan logo BMC + `PT Bintang Mandiri Cendrawasih` + tombol merah; dashboard menampilkan logo saja di header dan sidebar `#18181b` + aksen `#ef4444`; 0 console error | Lulus |
| T-01 (gagal & nonaktif) | Anonim / Admin | Login password salah (`WrongPassword999!`); nonaktifkan `joko@example.test` lalu coba login | Keduanya ditolak pada `/dashboard/login` (`Kredensial yang diberikan tidak dapat ditemukan.`); akun `joko@example.test` diaktifkan kembali | Lulus |
| T-02 | Admin | Buat user `Karyawan` tanpa `Karyawan Terkait`; buat user email duplikat `citra@example.test` | Ditolak (`karyawan Terkait wajib diisi.` dan `Alamat Email sudah digunakan oleh akun lain.`) | Lulus |
| T-03 / BUG-01 | Admin | Input `Gaji Pokok`: `1.000`, `1.500`, `1,500`, `-50000`, `1000.5`, `1e5`; lalu valid `1500000` & `0` | Seluruh input ambigu/negatif/pecahan/eksponen ditolak; input valid tersimpan (`JOB0004`) sebagai `Rp1.500.000` & `Rp0` | Lulus |
| T-06 | Finance | Generate batch periode `Januari 2027` (rekap belum ada) | Ditolak atomik (`Rekap absensi Januari 2027 belum tersedia untuk: EMP0001..EMP0010`); daftar batch tetap 2 | Lulus |
| T-08 | Finance | Generate ulang periode `Desember 2026` (sudah ada batch) | Ditolak (`Batch penggajian untuk periode ini sudah tersedia.`) | Lulus |
| T-10 | Admin + Finance | Ubah absensi `EMP0003` Des (`Hadir 21, Alpa 2`) → cek draft → coba `Sahkan` → `Hitung Ulang` → kembalikan absensi & `Hitung Ulang` | Snapshot draft tidak berubah otomatis (`Rp2.860.000`); `Sahkan` ditolak (`Data sumber berubah...`); `Hitung Ulang` memperbarui ke `Rp2.820.000` (bonus `Rp150.000` terjaga, total batch `Rp29.785.000`); setelah revert kembali `Rp2.860.000` / `Rp29.825.000` | Lulus |
| T-12 (alasan kosong) | Finance | `Kembalikan ke Draft` dengan `Alasan Pengembalian` kosong | Ditolak validasi `required`, modal tetap terbuka | Lulus |
| T-13 (tanggal masa depan) | Finance | `Tandai Dibayar` dengan tanggal masa depan `2026-12-03` | Datepicker menonaktifkan tanggal masa depan & submit ditolak validasi | Lulus |
| T-16 (approved) | Karyawan | Saat Des 2026 berstatus `Disahkan`, buka `/dashboard/my-payslips` & `/dashboard/payslips/13/pdf` | Hanya Nov 2026 (`paid`) yang tampil; PDF Des 2026 dibalas HTTP `403` | Lulus |
| T-17 | Admin + Karyawan | Ubah `JOB0003` `Gaji Pokok` `2500000` → `2600000`, cek slip `paid` Nov `EMP0003`, lalu kembalikan ke `2500000` | Detail slip Nov `EMP0003` tetap menampilkan snapshot `Gaji Pokok Rp2.500.000` & `Gaji Bersih Rp2.720.000` | Lulus |
| T-18 (generate saat trashed) | Finance | Hapus draft Des 2026 → coba generate Des 2026 → pulihkan dari `Draft Terhapus` | Generate ditolak dengan arahan memulihkan dari `Data Terhapus`; `Pulihkan` mengembalikan 10 detail (`Rp29.825.000`) | Lulus |
| T-19 / BUG-03 | Admin | Hapus `JOB0004` → pulihkan → hapus lagi; cek `JOB0001` terpakai; cek `Riwayat Aktivitas` | `JOB0001` tanpa tombol `Hapus`; event `Data master dihapus (soft delete)` & `Data master dipulihkan` untuk `JOB0004` tercatat dengan actor `Alya Pratama` | Lulus |
| T-20 (filter Disahkan) | Finance | Filter `Laporan Penggajian` Des 2026 + status `Disahkan` | Menampilkan judul `Disahkan (Belum Dicatat Dibayar)` dengan total `Rp29.825.000` | Lulus |
| T-21 (ubah peran Admin terakhir) | Admin | Ubah peran `alya@example.test` menjadi `Finance` | Ditolak (`Tidak dapat menonaktifkan atau mengubah peran Admin aktif terakhir.`) | Lulus |

### Sisa Batas Pengujian yang Belum Dieksekusi
- **T-07 (karyawan masa kerja parsial)**: belum diuji dengan fixture karyawan masuk/keluar tengah bulan agar dataset acuan 10 karyawan tetap bersih.
- **T-13 (tandai dibayar tanggal valid via UI)**: belum dieksekusi pada periode terpisah di luar dataset November/Desember (Desember dipertahankan tetap `Draft` untuk demo).
- **Konkurensi dua sesi serentak (race condition)** dan **rerun CLI seeder (BUG-02)**: belum dijalankan dalam sesi browser tunggal ini.
