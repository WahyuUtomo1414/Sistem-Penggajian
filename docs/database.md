# Rancangan Database Sistem Informasi Penggajian

Status: **usulan awal, belum berupa migration atau database terimplementasi**. Disusun 1 Desember 2026.

Dokumen ini memberikan gambaran database aplikasi penggajian berbasis Laravel dan Filament untuk skripsi. Acuan teknis adalah file Markdown yang langsung berada di folder `docs` proyek Sanitra, khususnya `database.md`, `architecture.md`, `filament-resource.md`, dan `filament-lifecycle-hook.md`. Tidak memakai dokumen dari subfolder Sanitra.

## 1. Ruang lingkup dan asumsi

- Satu perusahaan, penggajian bulanan, mata uang Rupiah.
- Tiga role: **Admin**, **Finance**, dan **Karyawan**.
- Absensi berupa rekap bulanan yang diinput Admin, bukan pencatatan masuk/pulang harian.
- Gaji terdiri dari gaji pokok, tunjangan jabatan, bonus, potongan alpa, dan potongan tambahan dengan alasan wajib jika nominalnya positif.
- Finance menyiapkan perhitungan, memeriksa, mengesahkan, dan mencatat pembayaran. Pengesahan ini adalah finalisasi oleh Finance; belum merupakan persetujuan oleh pemeriksa independen.
- Satu batch penggajian untuk satu bulan, berisi banyak karyawan. Pembayaran batch ditandai sekaligus setelah seluruh karyawan dalam batch selesai dibayar.
- Versi awal untuk karyawan bergaji bulanan penuh. Prorata karyawan masuk/keluar tengah bulan, lembur, pajak, BPJS, pinjaman, integrasi bank, dan pembayaran parsial belum dicakup.
- Kebijakan potongan pada dokumen ini adalah asumsi desain yang perlu dicocokkan dengan tempat penelitian sebelum implementasi.

Pembeda dari pembahasan jurnal acuan adalah penggajian massal per periode, finalisasi oleh Finance, akses slip pribadi, dan snapshot untuk menjaga histori gaji.

## 2. Role dan hak akses

| Kegiatan | Admin | Finance | Karyawan |
| --- | --- | --- | --- |
| Kelola akun dan role | Ya | Tidak | Tidak |
| Kelola karyawan dan jabatan beserta standar gaji | Ya | Lihat | Tidak |
| Input dan koreksi rekap absensi yang belum dikunci | Ya | Lihat | Tidak |
| Buat periode dan generate gaji | Tidak | Ya | Tidak |
| Isi bonus/potongan tambahan dan hitung ulang draft | Tidak | Ya | Tidak |
| Sahkan dan kembalikan gaji ke draft sebelum pembayaran | Tidak | Ya | Tidak |
| Tandai seluruh batch sudah dibayar | Tidak | Ya | Tidak |
| Lihat/cetak seluruh slip serta laporan penggajian | Tidak | Ya | Tidak |
| Lihat/cetak slip sendiri yang sudah dibayar | Tidak | Jika punya akun karyawan, hanya lewat akses pribadi | Ya |

Admin bukan super admin yang otomatis melewati seluruh pembatasan. Karena Admin mengatur akun, desain sederhana ini mengasumsikan Admin adalah pengelola tepercaya; setiap perubahan role perlu tercatat.

Role menggunakan pola Spatie Permission seperti acuan Sanitra. Nilai role: `admin`, `finance`, `employee`; label antarmuka dalam bahasa Indonesia. Tidak menambah kolom `role` pada `users`. Satu akun memiliki satu role bisnis pada versi awal.

Karyawan dibatasi melalui query berdasarkan `auth()->user()->employee_id` serta policy pada halaman detail dan unduh PDF. Menyembunyikan menu saja tidak cukup. Filter periode, total, dan laporan juga harus mengikuti batas akses ini.

## 3. Konvensi database dan arsitektur

### 3.1 Penamaan dan tipe data

- Tabel master memakai prefix `ms_`, transaksi memakai `trans_`, infrastruktur memakai `sys_`.
- `hd` berarti header batch, `dt` berarti rincian slip per karyawan.
- Primary key `id`: `bigint unsigned`. Foreign key mengarah ke `id`, bukan kode atau NIK.
- `users` tetap mengikuti nama tabel autentikasi Laravel. Model domain menetapkan `$table` secara eksplisit.
- Nominal memakai `decimal(20,6)` dengan cast `decimal:6`, mengikuti Sanitra. Nilai uang tidak dihitung menggunakan float PHP.
- Nomor karyawan, telepon, dan nomor rekening memakai string untuk mempertahankan nol di depan.
- Relasi transaksi memakai pembatasan penghapusan (`restrict`), agar penghapusan master tidak merusak histori.
- Data master yang sudah dipakai dinonaktifkan. Penggajian yang telah disahkan/dibayar tidak boleh dihapus.

### 3.2 Kolom umum

Kolom berikut tidak diulang pada tabel detail di bawah.

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint unsigned | Primary key |
| `active` | boolean | Khusus master, default true |
| `created_by` | bigint unsigned | FK users, wajib pada domain |
| `updated_by` | bigint unsigned nullable | FK users |
| `deleted_by` | bigint unsigned nullable | FK users |
| `created_at`, `updated_at` | timestamp | Timestamp Laravel |
| `deleted_at` | timestamp nullable | Soft delete |

Gunakan pola trait migration `MasterTableColumns` dan `TransactionTableColumns`, serta trait model `AuditedBySoftDelete` seperti Sanitra. `status_id` hanya ditambahkan pada header payroll; detail payroll dan absensi memakai kolom audit transaksi tanpa status. Trait-trait ini masih perlu dibuat di repo penggajian.

Model domain mewarisi `BaseMasterModel` atau `BaseTransactionModel`, keduanya turunan `BaseDomainModel`. `BaseDomainModel` memasang `AuditedBySoftDelete` dan `SoftDeletes` sekali untuk semua model domain. Base model adalah abstract class PHP, **bukan tabel database**. Trait migration tetap diperlukan karena pewarisan model tidak membuat kolom database. Detail kontraknya ada di [architecture.md](architecture.md).

Mengikuti trait Sanitra yang dibaca langsung, audit memakai user login; pada console tanpa login tersedia fallback user ID 1. Akun ID 1 harus sudah dibuat dan dicek keberadaannya sebelum seeding domain. Seeder sebaiknya tetap memasang actor secara eksplisit dengan `Auth::setUser()`. Tidak boleh memakai fallback saat request web atau menerima kolom audit dari input form.

`users`, tabel paket, dan `sys_code_sequence` tidak memakai semua kolom domain ini. User awal dibuat sebelum data domain; akun dinonaktifkan, bukan dihapus, agar FK audit tetap valid.

### 3.3 Pembagian layer

```text
Filament Resource / Page / Action
                ↓
Service: aturan bisnis + DB::transaction
                ↓
Model Eloquent: relasi, cast, scope
                ↓
Database: FK, unique, index
```

Perhitungan, generate ulang, pengesahan, dan pembayaran dipanggil eksplisit lewat service. Observer hanya untuk guard/invariant, bukan menjalankan alur bisnis. Enum PHP menyimpan role, jenis status, dan kode status; tabel status mengikuti pola Sanitra. Form, table, dan infolist Filament dipisahkan mengikuti struktur acuan.

## 4. Daftar tabel

| Kelompok | Tabel | Model / fungsi |
| --- | --- | --- |
| Akun | `users` | User |
| Master | `ms_position` | MsPosition: jabatan dan standar gaji |
| Master | `ms_employee` | MsEmployee: identitas karyawan |
| Master | `ms_status` | MsStatus: status batch penggajian |
| Transaksi | `trans_attendance` | TransAttendance: rekap bulanan |
| Transaksi | `trans_payroll_hd` | TransPayrollHd: periode dan finalisasi |
| Transaksi | `trans_payroll_dt` | TransPayrollDt: slip per karyawan |
| Infrastruktur | `sys_code_sequence` | Urutan kode otomatis |

Ada **tujuh tabel inti**, ditambah tabel sequence. Tabel bawaan Laravel (`sessions`, cache, jobs, reset password) dan tabel paket role/permission tidak termasuk hitungan tabel inti.

## 5. Detail tabel

### 5.1 `users`

Pertahankan kolom autentikasi bawaan Laravel: `id`, `name`, `email` unik, `password`, `email_verified_at`, `remember_token`, dan timestamps.

| Kolom tambahan | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `employee_id` | bigint unsigned | Ya | FK ms_employee, unique; satu karyawan maksimal satu akun |
| `active` | boolean | Tidak | Default true; user nonaktif tidak boleh mengakses panel |

Role Karyawan wajib memiliki `employee_id`. Admin/Finance boleh tidak terhubung karyawan. Hubungan ini tidak memberikan hak mengelola gaji sendiri di luar izin role. Password selalu hash. Perubahan role, status aktif, dan hubungan karyawan harus diaudit pada implementasi.

### 5.2 `ms_position`

| Kolom domain | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `code` | varchar(50) | Tidak | Unik, contoh JOB0001 |
| `name` | varchar(128) | Tidak | Nama jabatan |
| `basic_salary` | decimal(20,6) | Tidak | Gaji pokok bulanan, minimal nol |
| `position_allowance` | decimal(20,6) | Tidak | Tunjangan bulanan, default nol |
| `absence_deduction_per_day` | decimal(20,6) | Tidak | Potongan per hari alpa, default nol |
| `description` | text | Ya | Catatan |

Semua karyawan dalam jabatan yang sama memakai standar gaji yang sama pada versi awal. Perubahan standar hanya dipakai pada generate/hitung ulang draft berikutnya.

### 5.3 `ms_employee`

| Kolom domain | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `code` | varchar(50) | Tidak | Nomor karyawan internal unik, contoh EMP0001 |
| `name` | varchar(128) | Tidak | Nama lengkap |
| `position_id` | bigint unsigned | Tidak | FK ms_position |
| `joined_at` | date | Tidak | Tanggal mulai kerja |
| `resigned_at` | date | Ya | Tanggal keluar, tidak boleh sebelum joined_at |
| `email` | varchar(128) | Ya | Kontak karyawan; email login tetap di users |
| `phone` | varchar(30) | Ya | Telepon |
| `address` | text | Ya | Alamat |
| `bank_name` | varchar(100) | Ya | Nama bank |
| `bank_account_number` | varchar(50) | Ya | Nomor rekening |
| `bank_account_name` | varchar(128) | Ya | Nama pemilik rekening |

Karyawan tidak wajib memiliki akun login agar bisa digaji. `active` mengatur pilihan untuk transaksi baru, bukan mengubah histori. Generate memilih karyawan aktif dengan jabatan aktif, yang sudah masuk sebelum/tepat awal periode dan belum keluar sebelum akhir periode. Karyawan yang bekerja hanya sebagian bulan ditampilkan sebagai kasus belum didukung untuk diperiksa Finance; perlu kebijakan prorata lebih dulu dan tidak boleh diam-diam dianggap bergaji penuh atau dihilangkan dari informasi roster.

### 5.4 `ms_status`

| Kolom domain | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `type` | varchar(50) | Tidak | Nilai `payroll` untuk versi awal |
| `code` | varchar(50) | Tidak | draft, approved, paid |
| `name` | varchar(128) | Tidak | Label bahasa Indonesia |

Unique `(type, code)`. Seed dari enum status aplikasi, bukan input status bebas oleh pengguna.

| Code | Label | Perilaku |
| --- | --- | --- |
| `draft` | Draft | Detail masih dapat diperiksa dan dihitung ulang |
| `approved` | Disahkan | Detail dan absensi sumber terkunci |
| `paid` | Dibayar | Final; slip dapat diakses karyawan |

### 5.5 `trans_attendance`

Satu baris adalah satu rekap karyawan dalam satu bulan. `period` selalu tanggal pertama bulan, contoh `2026-12-01`.

| Kolom domain | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `employee_id` | bigint unsigned | Tidak | FK ms_employee |
| `period` | date | Tidak | Awal bulan |
| `working_days` | unsigned tinyint | Tidak | Jumlah hari kerja periode, 1–31 |
| `present_days` | unsigned tinyint | Tidak | Hari hadir, default nol |
| `permission_days` | unsigned tinyint | Tidak | Hari izin, default nol |
| `sick_days` | unsigned tinyint | Tidak | Hari sakit, default nol |
| `absent_days` | unsigned tinyint | Tidak | Hari alpa, default nol |
| `notes` | text | Ya | Catatan rekap |

Unique `(employee_id, period)`. Jumlah hadir + izin + sakit + alpa harus sama dengan `working_days`. Asumsi awal: hanya alpa menimbulkan potongan. Rekap yang dirujuk batch approved/paid tidak boleh diubah atau dihapus.

### 5.6 `trans_payroll_hd`

Satu header mewakili satu batch penggajian bulanan seluruh karyawan yang memenuhi kriteria.

| Kolom domain | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `code` | varchar(50) | Tidak | Unik, contoh PAY/26/12/0001 |
| `period` | date | Tidak | Awal bulan; unique |
| `status_id` | bigint unsigned | Tidak | FK ms_status dengan type payroll |
| `employee_count` | unsigned integer | Tidak | Jumlah detail; dihitung service |
| `total_gross` | decimal(20,6) | Tidak | Total pendapatan sebelum potongan |
| `total_deduction` | decimal(20,6) | Tidak | Total seluruh potongan |
| `total_net` | decimal(20,6) | Tidak | Total gaji bersih |
| `approved_by` | bigint unsigned | Ya | FK users; pengesah |
| `approved_at` | timestamp | Ya | Waktu pengesahan |
| `paid_by` | bigint unsigned | Ya | FK users; pencatat pembayaran |
| `paid_at` | timestamp | Ya | Waktu pencatatan status dibayar |
| `payment_date` | date | Ya | Tanggal pembayaran aktual; wajib saat ditandai dibayar |
| `notes` | text | Ya | Catatan batch |

Total dan jumlah karyawan dihitung dari detail, tidak menerima nilai total dari browser. Approved wajib memiliki metadata pengesahan; paid wajib memiliki metadata pengesahan dan pembayaran. `paid` berarti Finance telah mengonfirmasi pembayaran, bukan bukti transfer otomatis oleh sistem.

`payment_date` tidak boleh di masa depan atau sebelum tanggal pengesahan. `paid_at` menyimpan waktu pencatatan sistem, sehingga dapat berbeda tanggal dari pembayaran aktual.

### 5.7 `trans_payroll_dt`

Satu baris mewakili satu slip karyawan. Kolom snapshot sengaja disalin agar histori tidak mengikuti perubahan master.

| Kolom domain | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `payroll_hd_id` | bigint unsigned | Tidak | FK trans_payroll_hd |
| `employee_id` | bigint unsigned | Tidak | FK ms_employee |
| `attendance_id` | bigint unsigned | Tidak | FK trans_attendance; unique |
| `employee_code` | varchar(50) | Tidak | Snapshot nomor karyawan |
| `employee_name` | varchar(128) | Tidak | Snapshot nama |
| `position_name` | varchar(128) | Tidak | Snapshot jabatan |
| `working_days` | unsigned tinyint | Tidak | Snapshot hari kerja |
| `present_days` | unsigned tinyint | Tidak | Snapshot hadir |
| `permission_days` | unsigned tinyint | Tidak | Snapshot izin |
| `sick_days` | unsigned tinyint | Tidak | Snapshot sakit |
| `absent_days` | unsigned tinyint | Tidak | Snapshot alpa |
| `basic_salary` | decimal(20,6) | Tidak | Snapshot gaji pokok |
| `position_allowance` | decimal(20,6) | Tidak | Snapshot tunjangan |
| `bonus` | decimal(20,6) | Tidak | Input Finance, default nol |
| `absence_deduction_per_day` | decimal(20,6) | Tidak | Snapshot tarif potongan |
| `absence_deduction` | decimal(20,6) | Tidak | Hasil hitung potongan alpa |
| `other_deduction` | decimal(20,6) | Tidak | Input Finance, default nol |
| `other_deduction_notes` | text | Ya | Wajib jika potongan tambahan > 0 |
| `gross_salary` | decimal(20,6) | Tidak | Total pendapatan |
| `total_deduction` | decimal(20,6) | Tidak | Total potongan |
| `net_salary` | decimal(20,6) | Tidak | Gaji bersih |
| `notes` | text | Ya | Catatan bonus atau keterangan slip |

Unique `(payroll_hd_id, employee_id)`. Service wajib memastikan karyawan dan periode absensi cocok dengan detail serta header. Nomor slip diturunkan dari kode header + kode karyawan snapshot; tidak membutuhkan tabel atau sequence slip tersendiri.

Slip PDF dirender dari header dan snapshot detail, bukan master jabatan/karyawan terkini. PDF tidak perlu disimpan di database; unduh melalui endpoint terotorisasi.

### 5.8 `sys_code_sequence`

Mengikuti generator kode Sanitra agar tidak memakai `MAX(code) + 1`.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint unsigned | Primary key |
| `prefix` | varchar(20) | JOB, EMP, PAY |
| `year` | unsigned smallint | Tahun empat digit; master memakai 0 |
| `month` | unsigned tinyint | Bulan 1–12; master memakai 0 |
| `last_number` | unsigned bigint | Urutan terakhir |
| `created_at`, `updated_at` | timestamp | Timestamp |

Unique `(prefix, year, month)`. Master memakai JOB0001 / EMP0001 tanpa reset; payroll memakai PAY/YY/MM/0001 dengan bulan dari periode payroll, bukan tanggal tombol diklik. Generator memakai transaction dan row lock; pembuatan baris sequence pertama harus menangani konflik unique/retry.

## 6. Gambaran relasi

Diagram menyederhanakan FK audit dan metadata pengesahan agar mudah dibaca.

```mermaid
erDiagram
    MS_POSITION ||--o{ MS_EMPLOYEE : memiliki
    MS_EMPLOYEE o|--o| USERS : akun_opsional
    MS_EMPLOYEE ||--o{ TRANS_ATTENDANCE : rekap_bulanan
    MS_STATUS ||--o{ TRANS_PAYROLL_HD : status
    TRANS_PAYROLL_HD ||--|{ TRANS_PAYROLL_DT : berisi_slip
    MS_EMPLOYEE ||--o{ TRANS_PAYROLL_DT : menerima
    TRANS_ATTENDANCE ||--o| TRANS_PAYROLL_DT : sumber_rekap
```

Tambahan relasi: `approved_by`, `paid_by`, dan kolom audit mengarah ke `users.id`. `sys_code_sequence` berdiri sendiri. Header yang disimpan harus berisi minimal satu detail; pembuatan batch dan seluruh detail berlangsung atomik.

## 7. Rumus dan contoh

```text
absence_deduction = absent_days × absence_deduction_per_day
gross_salary      = basic_salary + position_allowance + bonus
total_deduction   = absence_deduction + other_deduction
net_salary        = gross_salary − total_deduction
```

Semua komponen nonnegatif. Tolak hasil gaji bersih negatif dengan pesan validasi, jangan otomatis mengubahnya menjadi nol. Versi awal menggunakan nominal Rupiah bulat; input dan tarif pecahan ditolak. Decimal tetap dipakai sebagai tipe penyimpanan mengikuti Sanitra.

Contoh: gaji pokok Rp3.000.000, tunjangan Rp300.000, bonus Rp100.000, alpa dua hari dengan tarif Rp50.000, potongan tambahan Rp50.000. Gaji kotor Rp3.400.000, total potongan Rp150.000, sehingga gaji bersih **Rp3.250.000**.

## 8. Alur dan penjagaan konsistensi

1. Admin melengkapi jabatan, karyawan, akun, dan rekap absensi.
2. Finance memilih bulan lalu generate batch draft. Jika tidak ada karyawan yang memenuhi kriteria atau rekap salah satu karyawan belum lengkap, proses ditolak seluruhnya; tidak melewati karyawan secara diam-diam.
3. Service menyalin master dan absensi menjadi snapshot, menghitung rincian, lalu menjumlahkan total header dalam satu transaksi.
4. Finance mengisi bonus/potongan tambahan. Semua perubahan menghitung ulang total melalui service.
5. Perubahan master atau absensi tidak otomatis mengubah draft. Finance memakai aksi **Hitung Ulang** untuk memperbarui snapshot; bonus dan potongan tambahan tetap dipertahankan untuk karyawan yang masih termasuk batch. Perubahan anggota batch ditampilkan untuk diperiksa Finance.
6. Sebelum pengesahan, service memastikan daftar karyawan, snapshot master, dan rekap masih sesuai sumber. Jika berubah, minta hitung ulang dan periksa kembali; jangan menghitung ulang diam-diam saat mengesahkan.
7. Finance mengesahkan draft. Service mengunci header dan sumber data yang diperlukan, lalu mengisi metadata pengesahan. Setelah itu detail dan absensi sumber terkunci.
8. Finance dapat mengembalikan approved ke draft hanya sebelum pembayaran, dengan alasan wajib di catatan. Metadata approved dikosongkan dan kejadian dicatat pada activity log. Paid tidak dapat dibuka kembali pada versi awal.
9. Setelah seluruh pembayaran selesai, Finance mengisi tanggal pembayaran dan menandai batch paid. Karyawan baru dapat melihat/mengunduh slipnya.

Semua mutasi payroll dan perubahan absensi memakai lock periode bersama, melalui baris sequence PAY/tahun/bulan, sebelum mengunci header yang sudah ada dan sumber/detail sesuai urutan ID. Penguncian sequence tidak selalu menaikkan nomor; ini juga menyinkronkan generate pertama ketika header belum ada. Detail kontraknya ada di [architecture.md](architecture.md). Penyimpanan absensi wajib memeriksa ulang status di dalam transaction; guard UI saja tidak cukup. Constraint unique tetap menjadi penjaga duplikasi ketika ada request bersamaan.

Soft-deleted record tetap memegang unique key. Draft yang dihapus dipulihkan lalu dibangun ulang pada header yang sama; jangan membuat batch baru dengan bulan yang sama atau mengakali unique dengan `deleted_at`. Aturan serupa berlaku untuk rekap absensi. Sinkronisasi detail memakai restore/update atau penghapusan permanen khusus detail draft dalam transaction; tidak boleh menghapus detail approved/paid.

Activity log mengikuti pola Sanitra untuk generate, hitung ulang, pengesahan, pengembalian ke draft beserta alasan, pembayaran, dan perubahan role. Tabel log memakai migration paket, bukan tabel transaksi tambahan buatan sendiri.

## 9. Service dan tampilan Filament

| Service usulan | Tanggung jawab |
| --- | --- |
| `Attendance/SaveAttendanceService` | Validasi rekap dan penjagaan periode terkunci |
| `Payroll/GeneratePayrollService` | Buat draft dan snapshot seluruh karyawan |
| `Payroll/RecalculatePayrollService` | Sinkronkan sumber dan hitung ulang draft |
| `Payroll/UpdatePayrollDetailService` | Simpan bonus/potongan dan hitung total |
| `Payroll/ApprovePayrollService` | Validasi kesiapan dan sahkan batch |
| `Payroll/ReturnPayrollToDraftService` | Buka kembali sebelum dibayar, catat alasan |
| `Payroll/MarkPayrollPaidService` | Finalisasi pembayaran batch |
| `Shared/GenerateCodeService` | Nomor otomatis master dan payroll |

Master jabatan/karyawan dan rekap absensi menggunakan Resource Filament. Payroll menggunakan Resource header dengan Relation Manager detail karyawan. Halaman **Slip Gaji Saya** menampilkan detail milik akun login yang header-nya paid. Laporan berupa filter periode, total penggajian, dan cetak rekap; belum membutuhkan tabel laporan tersendiri.

## 10. Urutan implementasi dan hal yang perlu dicocokkan

Urutan migration: users bawaan → master jabatan → karyawan → tambahan FK employee pada users → status → absensi → payroll header → payroll detail → sequence. FK audit dapat mengarah ke users yang sudah ada. Migration role/permission dan activity log mengikuti paket masing-masing.

Sebelum implementasi, cocokkan dengan objek penelitian:

- Apakah Finance memang berwenang melakukan finalisasi tanpa persetujuan pemilik?
- Apakah standar gaji per jabatan cukup, atau perlu nominal khusus per karyawan?
- Apakah izin/sakit bebas potongan dan bagaimana tarif alpa ditentukan?
- Apakah pembayaran dilakukan sekaligus, dan apakah karyawan masuk/keluar tengah bulan perlu dicakup?

Jawaban tersebut dapat mengubah aturan dan beberapa kolom. Dokumen ini tetap bisa dipakai sebagai gambaran awal tanpa memasang paket, menjalankan migration, atau mengubah data aplikasi.
