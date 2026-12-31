# Task 02 — Migration, Enum dan Model Domain

Status: [x] Selesai (migrasi MySQL & verifikasi form/duplikasi browser lulus). Dependensi: 01.

## Tujuan

Menerjemahkan database.md menjadi schema yang dapat dimigrasikan, dengan relasi dan cast konsisten.

## Acuan

[database.md](../database.md), [architecture.md](../architecture.md), BR-01/02/16/18/19 pada [srs.md](../srs.md).

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `database/migrations/<timestamp>_create_ms_position_table.php` | Master jabatan |
| `database/migrations/<timestamp>_create_ms_employee_table.php` | Master karyawan dan FK jabatan |
| `database/migrations/<timestamp>_add_employee_id_and_active_to_users_table.php` | FK nullable unique serta aktif akun |
| `database/migrations/<timestamp>_create_ms_status_table.php` | Unique type/code |
| `database/migrations/<timestamp>_create_trans_attendance_table.php` | Rekap employee/period unique |
| `database/migrations/<timestamp>_create_trans_payroll_hd_table.php` | Header period unique, total, pengesahan, pembayaran |
| `database/migrations/<timestamp>_create_trans_payroll_dt_table.php` | Snapshot dan FK; unique header/employee, attendance_id |
| `database/migrations/<timestamp>_create_sys_code_sequence_table.php` | Unique prefix/year/month |
| `app/Models/{MsPosition,MsEmployee,MsStatus,TransAttendance,TransPayrollHd,TransPayrollDt}.php` | Tabel eksplisit, cast dan relasi |
| `app/Models/User.php` | employee(), active cast dan relasi akun |
| `app/Enums/{RoleName,PayrollStatus,AutoCodePrefix}.php` | Nilai tetap, label dan metadata |

Kurung kurawal pada path adalah singkatan beberapa file, bukan satu nama file literal.

## Langkah kerja

1. Buat migration dalam urutan database.md, hindari FK employee pada users sebelum tabel employee tersedia.
2. Terapkan trait master/transaksi; absensi dan payroll detail memakai withStatus false.
3. Uang decimal(20,6), ID/FK bigint unsigned, tanggal periode date, nomor rekening string.
4. Terapkan FK restrict dan constraint unique yang tetap berlaku untuk soft-deleted row.
5. Buat relasi employee.position/user/attendances, header.status/details/approvedBy/paidBy, detail.header/employee/attendance serta relasi balik yang diperlukan.
6. Definisikan nama relasi konsisten dengan dokumen UI; update dokumen bila penamaan implementasi memerlukan penyesuaian.
7. Cast date/datetime/boolean/decimal; status_id tetap FK numerik, bukan enum string.
8. Jalankan migration pada database testing/development yang benar; jangan memakai destructive reset pada data yang perlu dipertahankan.

## Verifikasi dan kriteria selesai

- [ ] Seluruh kolom domain pada database.md tersedia tepat satu kali.
- [ ] Duplikasi employee/period, header period, dan detail header/employee ditolak DB.
- [ ] FK dan relasi tidak orphan; soft delete tidak membebaskan unique key.
- [ ] Nominal dan rekening tidak kehilangan presisi/nol awal.
- [ ] Schema ditinjau terhadap database.md dan status migration lokal dilaporkan; duplikasi serta relasi diperiksa lewat form/list setelah Resource tersedia. Browser tidak membuktikan rollback migration, sehingga aspek tersebut tidak boleh diklaim teruji.

## Di luar task

Rumus gaji, generator kode, service transaksi dan resource UI.

## Contoh data seeder — 10 karyawan, 2 periode

Bagian ini adalah **spesifikasi data contoh**, bukan seeder yang sudah dijalankan. Master/akun/absensi dibuat pada task 03; dua batch payroll dilengkapi setelah service task 07–09 tersedia. Gunakan service untuk membuat snapshot dan total, jangan insert hasil penggajian manual untuk melewati alur bisnis.

Seluruh identitas fiktif. Dataset utama berisi tepat **10 karyawan aktif** dan periode **November 2026 (`2026-11-01`)** serta **Desember 2026 (`2026-12-01`)**. Seeder juga mengisi riwayat Juni sampai Oktober 2026. Tanggal masuk karyawan antara Maret 2022 dan Februari 2025, tanpa tanggal keluar, sehingga memenuhi syarat gaji bulanan penuh.

### A. Jabatan dan standar gaji

Nominal pada tabel ditulis sebagai Rupiah bulat. Seeder menyimpan nilai kanonis, misalnya string `'3000000.000000'`, bukan string format tampilan `'3.000.000'` atau float.

| Kode | Nama jabatan | Gaji pokok | Tunjangan | Potongan alpa/hari |
| --- | --- | --- | --- | --- |
| JOB0001 | Administrasi | 3.000.000 | 300.000 | 50.000 |
| JOB0002 | Keuangan | 4.000.000 | 500.000 | 75.000 |
| JOB0003 | Staf Operasional | 2.500.000 | 250.000 | 40.000 |

Jabatan dan role adalah konsep berbeda: jabatan menentukan standar gaji, role menentukan izin aplikasi. Nama jabatan tidak dipakai untuk memutuskan hak akses.

### B. Karyawan dan akun demonstrasi

| Kode karyawan | Nama fiktif | Jabatan | Email login contoh | Role |
| --- | --- | --- | --- | --- |
| EMP0001 | Alya Pratama | JOB0001 | alya@bintangmandiricendrawasih.co.id | admin |
| EMP0002 | Bima Saputra | JOB0002 | bima@bintangmandiricendrawasih.co.id | finance |
| EMP0003 | Citra Lestari | JOB0003 | citra@bintangmandiricendrawasih.co.id | employee |
| EMP0004 | Dimas Putra | JOB0003 | dimas@bintangmandiricendrawasih.co.id | employee |
| EMP0005 | Eka Wulandari | JOB0003 | eka@bintangmandiricendrawasih.co.id | employee |
| EMP0006 | Farhan Akbar | JOB0003 | farhan@bintangmandiricendrawasih.co.id | employee |
| EMP0007 | Gita Maharani | JOB0003 | gita@bintangmandiricendrawasih.co.id | employee |
| EMP0008 | Hadi Santoso | JOB0003 | hadi@bintangmandiricendrawasih.co.id | employee |
| EMP0009 | Intan Permata | JOB0003 | intan@bintangmandiricendrawasih.co.id | employee |
| EMP0010 | Joko Firmansyah | JOB0003 | joko@bintangmandiricendrawasih.co.id | employee |

Dataset lengkap memiliki 10 akun: satu Admin, satu Finance, delapan Karyawan. Akun bootstrap Admin digunakan kembali dan dihubungkan ke EMP0001 setelah master karyawan dibuat; jangan membuat akun Admin kesebelas. Semua akun aktif dan setiap `employee_id` unique. Password berasal konfigurasi/input lokal, tidak ditulis pada dokumen/repo. Telepon, alamat, rekening, dan tanggal masuk terisi lengkap dengan data fiktif yang ditulis di `DemoPayrollSeeder`.

Admin tetap ikut digaji sebagai karyawan tetapi tidak otomatis mendapat menu payroll atau slip pribadi; ikuti matriks izin yang sudah ditetapkan. Finance bisa mengakses slip pribadinya melalui jalur own employee, selain akses global Finance.

#### Contoh input seeder user

Target file: `database/seeders/DemoUserSeeder.php`, dipanggil setelah master karyawan dan role tersedia. `BootstrapUserSeeder` tetap membuat Admin pertama sebelum penulisan domain. Pada database demo bersih, konfigurasi bootstrap memakai `alya@bintangmandiricendrawasih.co.id`; DemoUserSeeder menghubungkan akun tersebut ke EMP0001 dan membuat sembilan akun lainnya.

```php
$demoUsers = [
    ['employee_code' => 'EMP0001', 'email' => 'alya@bintangmandiricendrawasih.co.id', 'role' => 'admin'],
    ['employee_code' => 'EMP0002', 'email' => 'bima@bintangmandiricendrawasih.co.id', 'role' => 'finance'],
    ['employee_code' => 'EMP0003', 'email' => 'citra@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0004', 'email' => 'dimas@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0005', 'email' => 'eka@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0006', 'email' => 'farhan@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0007', 'email' => 'gita@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0008', 'email' => 'hadi@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0009', 'email' => 'intan@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
    ['employee_code' => 'EMP0010', 'email' => 'joko@bintangmandiricendrawasih.co.id', 'role' => 'employee'],
];
```

Kontrak implementasi per baris:

1. Resolve employee berdasarkan `code`, bukan asumsi ID 1–10; `name` user diambil dari nama employee pada tabel B.
2. Gunakan email sebagai kunci akun, employee_id sebagai relasi unique, active true; validasi role terhadap enum dan role yang sudah di-seed.
3. Untuk akun baru, ambil password demo dari konfigurasi lokal wajib, lalu hash dengan fasilitas Laravel. Tolak password konfigurasi kosong; tidak ada password fallback dalam source code.
4. Pada seed pertama, satu password demo lokal boleh dipakai untuk demonstrasi development/testing. Jangan mencetak password ke output seeder/log atau dokumen.
5. Gunakan syncRoles untuk satu role, bukan kolom role pada users. Setelah SaveUserService tersedia pada task 04, pakai service itu untuk menyimpan akun/role dan log; sebelum itu gunakan jalur bootstrap/seeding terkontrol dengan validasi/log setara.
6. Akun Admin bootstrap boleh dihubungkan pertama kali ke EMP0001. Jika bootstrap/email/relasi existing berbeda dari konfigurasi demo, laporkan konflik; jangan mengubah akun nyata atau membuat Admin kesebelas diam-diam.
7. Pada rerun, verifikasi akun existing dan lewati jika sesuai. Jangan reset password, role, status aktif atau memindahkan employee_id tanpa tindakan eksplisit. Konflik dihentikan/dilaporkan.

Akun Citra sampai Joko menguji slip pribadi; Bima menguji alur Finance; Alya menguji master/absensi. Data user ini masih contoh dalam Markdown, belum seeder PHP yang dijalankan.

### C. Rekap absensi November 2026

Semua baris berikut memakai `period = 2026-11-01` dan `working_days = 21`. Hari kerja adalah nilai dataset demonstrasi, bukan fitur perhitungan kalender/libur otomatis.

| Karyawan | Hadir | Izin | Sakit | Alpa | Jumlah |
| --- | --- | --- | --- | --- | --- |
| EMP0001 | 20 | 1 | 0 | 0 | 21 |
| EMP0002 | 21 | 0 | 0 | 0 | 21 |
| EMP0003 | 19 | 0 | 0 | 2 | 21 |
| EMP0004 | 20 | 0 | 1 | 0 | 21 |
| EMP0005 | 20 | 0 | 0 | 1 | 21 |
| EMP0006 | 19 | 1 | 1 | 0 | 21 |
| EMP0007 | 21 | 0 | 0 | 0 | 21 |
| EMP0008 | 18 | 1 | 0 | 2 | 21 |
| EMP0009 | 20 | 0 | 1 | 0 | 21 |
| EMP0010 | 21 | 0 | 0 | 0 | 21 |

### D. Rekap absensi Desember 2026

Semua baris berikut memakai `period = 2026-12-01` dan `working_days = 23`.

| Karyawan | Hadir | Izin | Sakit | Alpa | Jumlah |
| --- | --- | --- | --- | --- | --- |
| EMP0001 | 23 | 0 | 0 | 0 | 23 |
| EMP0002 | 22 | 1 | 0 | 0 | 23 |
| EMP0003 | 22 | 0 | 0 | 1 | 23 |
| EMP0004 | 21 | 0 | 2 | 0 | 23 |
| EMP0005 | 23 | 0 | 0 | 0 | 23 |
| EMP0006 | 22 | 1 | 0 | 0 | 23 |
| EMP0007 | 22 | 0 | 0 | 1 | 23 |
| EMP0008 | 21 | 0 | 0 | 2 | 23 |
| EMP0009 | 22 | 0 | 1 | 0 | 23 |
| EMP0010 | 20 | 1 | 1 | 1 | 23 |

Rekap penuh Desember adalah data simulasi, bukan klaim kehadiran aktual sampai akhir bulan. Jangan memakai data tersebut pada lingkungan operasional atau menganggapnya hasil penelitian lapangan.

### E. Bonus dan potongan tambahan

Default seluruh bonus/potongan tambahan nol. Terapkan pengecualian berikut lewat UpdatePayrollDetailService setelah generate dan sebelum pengesahan.

| Periode | Karyawan | Bonus | Potongan tambahan | Alasan/catatan |
| --- | --- | --- | --- | --- |
| November | EMP0003 | 100.000 | 50.000 | Bonus kinerja demo; potongan koreksi administrasi demo |
| November | EMP0007 | 200.000 | 0 | Bonus kinerja demo |
| November | EMP0009 | 0 | 100.000 | Potongan koreksi administrasi demo |
| Desember | EMP0003 | 150.000 | 0 | Bonus kinerja demo |
| Desember | EMP0007 | 100.000 | 0 | Bonus kinerja demo |
| Desember | EMP0008 | 0 | 25.000 | Potongan koreksi administrasi demo |

Alasan potongan ditaruh pada `other_deduction_notes`; catatan bonus pada `notes`. Contoh ini tidak menambah modul pinjaman/kasbon atau kebijakan potongan nyata.

### F. Dua batch dan hasil yang diharapkan

| Periode | Kode contoh | Status demo | Detail | Gaji kotor | Total potongan | Gaji bersih |
| --- | --- | --- | --- | --- | --- | --- |
| November 2026 | PAY/26/11/0001 | paid | 10 | 30.100.000 | 350.000 | 29.750.000 |
| Desember 2026 | PAY/26/12/0001 | draft | 10 | 30.050.000 | 225.000 | 29.825.000 |

Kode di atas adalah hasil yang diharapkan pada database demo bersih; tetap gunakan generator, bukan hardcode nomor transaksi. November paid disiapkan agar Karyawan bisa melihat slip final, Desember draft agar Finance bisa mencoba edit, hitung ulang dan pengesahan. Belum ada metadata approved/paid pada draft Desember.

Untuk November, panggil generate → update komponen → approve → mark paid sebagai actor Finance. Gunakan waktu sistem untuk approved_at/paid_at dan tanggal pembayaran pada hari seed dijalankan, yang tidak mendahului pengesahan. Bulan penggajian boleh berbeda dari tanggal pembayaran. Jangan memalsukan tanggal approval ke November atau menggunakan pembayaran November jika approval baru dilakukan Desember. Dataset dua bulan ini dijalankan pada/sesudah 1 Desember 2026 pada lingkungan demo terpisah; jangan mengubah waktu sistem untuk memaksa skenario browser.

Contoh perhitungan EMP0003:

- November: 2.500.000 + 250.000 + 100.000 − (2 × 40.000) − 50.000 = **2.720.000**.
- Desember: 2.500.000 + 250.000 + 150.000 − (1 × 40.000) = **2.860.000**.

### G. Bentuk data input seeder

Contoh potongan array PHP untuk rekap, bukan file seeder lengkap atau SQL insert langsung:

```php
$attendanceRows = [
    // employee_code, period, working_days, present, permission, sick, absent
    ['EMP0003', '2026-11-01', 21, 19, 0, 0, 2],
    ['EMP0003', '2026-12-01', 23, 22, 0, 0, 1],
];

$adjustments = [
    [
        'employee_code' => 'EMP0003',
        'period' => '2026-11-01',
        'bonus' => '100000.000000',
        'other_deduction' => '50000.000000',
        'other_deduction_notes' => 'Potongan koreksi administrasi demo',
        'notes' => 'Bonus kinerja demo',
    ],
];
```

Implementasi seeder melengkapi seluruh baris tabel A–E, resolve employee/jabatan berdasarkan kode dan status berdasarkan type/code, serta memakai ID hasil lookup sebagai FK. Saat menulis master/absensi, gunakan actor Admin; untuk mutasi payroll gunakan actor Finance. Jangan mengandalkan ID auto-increment tertentu selain prosedur fallback bootstrap yang sudah dijelaskan.

### H. Checklist validasi dataset

- [ ] Tiga jabatan aktif dan tepat 10 karyawan aktif, bukan 10 ditambah fixture lain.
- [ ] Sepuluh akun terhubung ke sepuluh karyawan, dengan role 1 Admin / 1 Finance / 8 Karyawan.
- [ ] Dua puluh rekap absensi: 10 November, 10 Desember; setiap jumlah hari valid.
- [ ] Setelah task 09 tersedia: dua header dan total 20 detail, masing-masing 10 per bulan.
- [ ] Total batch dan contoh EMP0003 sesuai bagian F, dihitung service, bukan disalin manual.
- [ ] Rerun seeder tidak menduplikasi, mereset paid, atau menimpa password/data final. Record yang sudah ada dilewati/verifikasi; konflik dilaporkan.
- [ ] Skenario karyawan nonaktif, parsial atau rekap tidak lengkap dibuat di fixture tes terpisah; tidak mengubah jumlah dataset demo utama.
