# Hasil Pengujian Penerimaan (Browser-Only)

## Ringkasan status terkini

- **Bagian 1–4** adalah hasil sesi pertama, sebelum perbaikan `45c5b8b`.
- **Bagian 5** adalah retest pada commit `6b15998`. Semua skenario yang dijalankan pada sesi itu lulus.
- T-04, T-05, T-09, T-11, T-14, T-15 dan T-22 tidak tercatat diulang pada `6b15998`, tetapi sudah diulang pada bagian 6.
- **Bagian 6** adalah uji menyeluruh 24 Desember 2026 pada database terpisah. T-01 sampai T-22, konkurensi dua sesi, rerun seeder, tampilan dan PDF ekstrem sudah dijalankan. Sebelas temuan diperbaiki dan diuji ulang.
- Tema putih-merah, halaman profil dan widget dasbor (`adc4519`–`354452a`) sudah diperiksa pada bagian 6. Hasil visual sidebar hijau pada bagian 1 dan sidebar gelap pada bagian 5 adalah histori tampilan lama.

---

Tanggal pengujian: **2 Desember 2026**
Lingkungan: PHP `8.4.16`, Laravel `13.44.1`, Filament `5.12.3`, MySQL `9.5.0` (`sistem_penggajian`), server lokal `http://127.0.0.1:8099`.
Catatan: email akun di dokumen ini adalah email saat pengujian. Sejak 31 Desember 2026 domain akun demo diganti menjadi `bintangmandiricendrawasih.co.id`.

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

### Sisa Batas Pengujian pada Sesi `6b15998`

Ketiga butir berikut sudah dijalankan pada bagian 6.
- **T-07 (karyawan masa kerja parsial)**: belum diuji dengan fixture karyawan masuk/keluar tengah bulan agar dataset acuan 10 karyawan tetap bersih.
- **T-13 (tandai dibayar tanggal valid via UI)**: belum dieksekusi pada periode terpisah di luar dataset November/Desember (Desember dipertahankan tetap `Draft` untuk demo).
- **Konkurensi dua sesi serentak (race condition)** dan **rerun CLI seeder (BUG-02)**: belum dijalankan dalam sesi browser tunggal ini.

---

## 6. Uji Menyeluruh Browser — 24 Desember 2026

Kode yang diuji: commit `354452a` ditambah perbaikan BUG-05 sampai BUG-15 (belum di-commit saat pengujian). Lingkungan: PHP `8.4`, Laravel `13.44.1`, Filament `5.12.3`, MySQL, server lokal dengan 6 worker agar request dapat berjalan paralel. Data berada di database terpisah `sistem_penggajian_uji`. Sidik jari sepuluh tabel database demo `sistem_penggajian` sama sebelum dan sesudah pengujian.

Metode: browser saja, tanpa unit test atau feature test. Sebagian input dan klik dijalankan dengan skrip di dalam halaman agar banyak variasi dan dua sesi dapat dikirim serentak. Database hanya dibaca untuk mencocokkan hasil.

### 6.1 Skenario T-01 sampai T-22

| ID | Variasi yang dijalankan | Hasil aktual | Status |
| --- | --- | --- | --- |
| T-01 | 9 URL anonim termasuk PDF; sandi salah; akun nonaktif; akun dinonaktifkan saat sesinya masih terbuka; logout | Anonim diarahkan ke login; kredensial ditolak; sesi akun nonaktif langsung dibalas 403 di semua halaman, PDF dan simpan profil; setelah logout PDF kembali meminta login | Lulus |
| T-02 | Tanpa karyawan, karyawan sudah punya akun, email ganda beda huruf besar, sandi pendek, peran palsu | Semua ditolak | Lulus |
| T-03 | Negatif, `1500.5`, `1.000`, `1,500`, `1e6`, huruf, kosong, terlalu besar; teks terlalu panjang; tanggal tidak ada; keluar sebelum masuk | Semua ditolak, tidak ada data rusak tersimpan | Lulus |
| T-04, T-05 | Rekap ganda; jumlah tidak cocok; negatif; pecahan; 0 dan 32 hari; rekap ganda saat data lama terhapus | Semua ditolak dengan pesan | Lulus |
| T-06 | Generate saat rekap kurang | Batal seluruhnya, tidak ada batch parsial | Lulus |
| T-07 | Oktober 2026: masuk 1 Okt, keluar 31 Okt, masuk 15 Okt, keluar 20 Okt, nonaktif, belum masuk | Hanya 12 karyawan penuh yang masuk. Dua karyawan parsial disebut dalam peringatan | Lulus |
| T-08 | Generate ulang periode yang sudah ada | Ditolak | Lulus |
| T-09 | Potongan tanpa alasan, alasan spasi, bersih negatif, `1.500`, `-5`; bersih nol; catatan berisi `<script>` | Input salah ditolak dan modal tetap terbuka; bersih nol diterima; skrip tampil sebagai teks; total sesuai hitungan manual | Lulus |
| T-10 | Sumber berubah lalu sahkan; Hitung Ulang | Pengesahan ditolak; Hitung Ulang mempertahankan bonus dan potongan | Lulus |
| T-11, T-14 | Aksi dari halaman lama dan request langsung pada batch disahkan dan dibayar | Tidak ada data yang berubah | Lulus |
| T-12 | Alasan kosong, spasi, valid | Dua pertama ditolak; yang valid membersihkan metadata pengesahan | Lulus |
| T-13 | Sebelum pengesahan, besok, kosong, bukan tanggal, hari ini | Hanya tanggal valid diterima; batch menjadi Dibayar dengan metadata lengkap | Lulus |
| T-15, T-16 | Slip dan PDF milik sendiri, orang lain, draft, disahkan, batch terhapus | Hanya slip sendiri yang sudah dibayar dapat dibuka; lainnya 403 atau 404 | Lulus |
| T-17 | Nama karyawan, nama jabatan dan gaji diubah setelah dibayar | Slip lama tidak berubah | Lulus |
| T-18 | Hapus draft, generate, pulihkan | Generate ditolak; draft pulih utuh | Lulus |
| T-19 | Hapus dan pulihkan jabatan, karyawan dan rekap absensi; hapus master yang dipakai | Berhasil untuk data tanpa riwayat; tombol Hapus tidak tersedia untuk master yang dipakai; log Admin tidak memuat payroll | Lulus |
| T-20 | Laporan semua status, draft, disahkan, dibayar; periode ngawur | Total sesuai filter; periode ngawur ditangani (BUG-06) | Lulus setelah perbaikan |
| T-21 | Nonaktifkan dan ganti peran Admin terakhir | Ditolak | Lulus |
| T-22 | Matriks URL tiga peran; ganti peran saat sesi terbuka; memaksa peran lewat request profil | Hak akses mengikuti peran terbaru seketika; peran tidak dapat diubah dari profil | Lulus |

Halaman profil: email milik orang lain, sandi saat ini salah, konfirmasi berbeda dan sandi pendek ditolak. Mengganti nama dan sandi berhasil; setelah itu sandi lama ditolak dan sandi baru dapat dipakai login.

### 6.2 Dua sesi serentak

Dua sesi login terpisah mengirim aksi pada waktu yang sama. Kolom selisih adalah beda waktu kirim di browser.

| Percobaan | Selisih kirim | Hasil | Status |
| --- | --- | --- | --- |
| Dua rekap absensi, karyawan berbeda, bulan baru | 7 ronde, 0–360 ms | Semua tersimpan. MySQL mencatat 1 deadlock yang diulang otomatis (BUG-11) | Lulus setelah perbaikan |
| Dua rekap absensi, karyawan sama | 3 ronde, 250–350 ms | Satu tersimpan, satu ditolak dengan pesan | Lulus, tumpang tindih tidak pasti |
| Dua karyawan baru | 4 ronde, 0 ms | Delapan kode berurutan tanpa duplikat | Lulus |
| Dua generate Januari 2027 | 0 ms | Satu batch; sesi lain menerima pesan batch sudah tersedia | Lulus |
| Dua edit slip berbeda | 2 ronde 0 ms; 2 ronde tidak bertepatan | Semua perubahan tersimpan; total batch sama dengan jumlah rincian | Lulus |
| Dua edit slip yang sama | 0 ms | Simpanan terakhir yang berlaku; total tetap cocok | Lulus |
| Edit slip dan Hitung Ulang | 0 ms | Keduanya berhasil; bonus tidak hilang | Lulus |
| Edit slip dan Sahkan | 0 ms | Disahkan; edit tidak mengubah data | Lulus |
| Ubah absensi dan Sahkan | 0 ms | Disahkan; ubah absensi ditolak (403) | Lulus |
| Ubah gaji jabatan dan Sahkan | 0 ms | Disahkan dengan gaji lama; gaji baru tersimpan untuk periode berikutnya | Lulus |
| Nonaktifkan karyawan dan Sahkan | 3 ronde, 0 ms | Perubahan karyawan selesai lebih dulu; pengesahan ditolak dan menyebut karyawan yang keluar dari roster | Lulus |
| Dua Tandai Dibayar | 0 ms | Satu catatan pembayaran | Lulus |

### 6.3 Seeder, tampilan dan PDF

| Area | Hasil aktual | Status |
| --- | --- | --- |
| Rerun seeder (BUG-02) | Dijalankan 3 kali. Sidik jari semua tabel tetap sama, termasuk saat ada draft dan rekap yang sengaja dihapus | Lulus |
| Dasbor tiga peran | Kartu, grafik dan tabel tampil; dua kesalahan data ditemukan (BUG-12, BUG-13) | Lulus setelah perbaikan |
| Desktop 1440 px dan ponsel 375 px | Sidebar putih-merah dan menu ponsel tampil benar; 8 halaman Finance tidak melebar melewati layar | Lulus |
| PDF ekstrem | Nama 113 karakter, nominal Rp999.999.999.999, alasan dan catatan panjang tidak terpotong; slip berlanjut ke halaman kedua | Lulus |
| Total nominal besar | Total bersih Rp2.000.048.830.431 sama antara batch, rincian, layar dan PDF | Lulus |

### 6.4 Batas pengujian

- Waktu kirim request diukur di browser. Urutan proses di dalam server disimpulkan dari hasil akhirnya, bukan diamati langsung.
- Pada balapan absensi dan gaji jabatan, Sahkan selesai lebih dulu; pada balapan karyawan, perubahan data selesai lebih dulu. Kombinasi lainnya tidak muncul dalam percobaan.
- Penambahan karyawan baru yang serentak dengan pengesahan belum dicoba; yang diuji adalah penonaktifan karyawan.
- Rollback akibat kegagalan server di tengah proses tidak dapat dipicu lewat UI, sehingga belum terverifikasi.
- Pengujian memakai Chromium bawaan alat uji. Safari, Firefox, ponsel fisik dan hosting belum dicoba.
- Tidak ada uji beban dan tidak ada pengukuran efisiensi atau kepuasan pengguna.

## 7. Uji Ulang Setelah Pembaruan Paket — 31 Desember 2026

Paket diperbarui untuk menutup celah keamanan, termasuk celah kritis pada Livewire `4.4.10`. Lingkungan: PHP `8.4`, Laravel `13.50.0`, Filament `5.12.7`, Livewire `4.4.14`, MySQL `9.5.0`, salinan proyek terpisah dengan database `sistem_penggajian_rilis`.

| Area | Hasil aktual | Status |
| --- | --- | --- |
| Instalasi dari awal, `APP_ENV=production` | Composer tanpa paket dev, build, migration dan tiga seeder berhasil; seeder demo menolak dijalankan | Lulus |
| Instalasi dari awal, `APP_ENV=staging` | Akun dan data demo terbuat | Lulus |
| Hak akses tiga peran dan tamu | URL terlarang dibalas 403; tamu diarahkan ke login; slip milik orang lain ditolak | Lulus |
| Alur Finance | Edit slip, potongan tanpa alasan ditolak, sahkan, kembali ke draft, sahkan lagi, tandai dibayar | Lulus |
| Total dan PDF | Total batch sama dengan jumlah rincian; PDF slip dan laporan terbuka | Lulus |
| Absensi serentak | 3 ronde, masing-masing 3 karyawan pada bulan baru; 9 rekap tersimpan | Lulus |
| Log aplikasi | Tidak ada error | Lulus |

Batas: ini uji ulang alur utama, bukan pengulangan seluruh skenario bagian 6. MariaDB dan hosting belum diuji. `composer audit` masih melaporkan satu celah tingkat sedang pada `openspout/openspout` saat membaca berkas XLSX; aplikasi tidak memiliki fitur impor berkas.
