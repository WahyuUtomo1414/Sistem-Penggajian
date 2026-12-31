# Standar Filament Resource Penggajian

Status: Resource telah diimplementasikan di `app/Filament/Resources`. Spesifikasi ini diadaptasi dari `docs/filament-resource.md` Sanitra sesuai permintaan pemilik, dengan scope penggajian yang lebih sederhana.

Acuan: [database.md](database.md), [architecture.md](architecture.md), [permissions.md](permissions.md), [filament-lifecycle-hook.md](filament-lifecycle-hook.md). Contoh struktur mengikuti pola Filament modular pada acuan Sanitra; namespace/signature final dicocokkan dengan versi yang dipasang.

## 1. Panel dan prinsip

- Satu panel bernama `dashboard`, path `/dashboard`, untuk tiga role.
- Label, judul, helper text, notifikasi dan validasi bahasa Indonesia.
- Nama Resource/Class/slug bahasa Inggris; prefix Ms/Trans tidak terlihat di menu.
- Login bawaan Filament. Tema sidebar di [filament-custom.md](filament-custom.md).
- Resource hanya menyiapkan UI dan memanggil service; tidak menyimpan formula gaji dalam callback field.
- Halaman List memakai pagination; eager-load relasi jabatan, status dan actor yang ditampilkan.
- Scope soft delete tidak dilepas secara global pada semua query; hanya jalur recycle bin terotorisasi.

## 2. Resource dan navigasi

| Model / Page | Label | Slug | Grup | Urutan | Actor |
| --- | --- | --- | --- | --- | --- |
| TransAttendance | Rekap Absensi | attendance | Operasional | 1 | Admin, Finance baca |
| TransPayrollHd | Penggajian | payrolls | Keuangan | 1 | Finance |
| PayrollReport Page | Laporan Penggajian | payroll-report | Keuangan | 2 | Finance |
| MyProfile Page | Data Saya | my-profile | Pribadi | 1 | Semua peran yang terhubung employee |
| MyPayslips Page | Slip Gaji Saya | my-payslips | Pribadi | 2 | Karyawan; Finance jika terhubung employee |
| MsEmployee | Karyawan | employees | Master Data | 1 | Admin, Finance baca |
| MsPosition | Jabatan | positions | Master Data | 2 | Admin, Finance baca |
| User | Pengguna | users | Pengguna | 1 | Admin |
| ActivityLog Page | Riwayat Aktivitas | activity-logs | Sistem | 1 | Admin/Finance sesuai scope |

Dashboard memakai landing bawaan panel dengan widget sesuai izin. Urutan grup: Operasional, Keuangan, Pribadi, Master Data, Pengguna, Sistem. Master Data dan Sistem boleh dilipat default. Grup tanpa menu yang diizinkan tidak ditampilkan.

`TransPayrollDt` tidak mempunyai Resource/menu CRUD terpisah; dikelola melalui relation manager header. `ms_status` dan sequence tidak mempunyai Resource umum. Tidak perlu Resource role/permission bebas.

## 3. Struktur modular wajib

Contoh untuk jabatan:

```text
app/Filament/Resources/MsPositions/
  MsPositionResource.php
  Pages/
    ListMsPositions.php
    CreateMsPosition.php
    ViewMsPosition.php
    EditMsPosition.php
  Schemas/
    MsPositionForm.php
    MsPositionInfolist.php
  Tables/
    MsPositionsTable.php
```

Pola yang sama untuk `MsEmployees`, `TransAttendances`, dan `Users`. User cukup List/Create/Edit; resource domain memiliki View. Payroll mempunyai List/Create/View; pengeditan catatan batch melalui action khusus draft, bukan form Edit bebas yang dapat mengganti periode/status.

```text
app/Filament/Resources/TransPayrollHds/
  TransPayrollHdResource.php
  Pages/
    ListTransPayrollHds.php
    CreateTransPayrollHd.php
    ViewTransPayrollHd.php
  Schemas/
    TransPayrollHdForm.php
    TransPayrollHdInfolist.php
  Tables/
    TransPayrollHdsTable.php
  RelationManagers/
    DetailsRelationManager.php
```

Resource class mendelegasikan `form`, `infolist`, dan `table` ke class tersebut. Jangan menumpuk semua schema di Resource atau class Page. Relation manager boleh memisahkan schema/table ke file sendiri bila mulai panjang.

## 4. Properti Resource

Set eksplisit model, navigation group, icon, navigation label, model label, plural model label, slug dan navigation sort. Contoh konseptual:

```php
protected static ?string $model = MsPosition::class;
protected static ?string $navigationLabel = 'Jabatan';
protected static ?string $modelLabel = 'Jabatan';
protected static ?string $pluralModelLabel = 'Jabatan';
protected static ?string $slug = 'positions';
protected static ?int $navigationSort = 2;
```

Tipe properti group/icon mengikuti versi Filament terpasang, termasuk union enum bila diperlukan. Icon: jabatan briefcase, karyawan identification, absensi calendar-days, penggajian banknotes, slip document-text, pengguna users. Slug tidak memakai ms-/trans-.

## 5. Layout form dan infolist

Ikuti pola Sanitra: section selebar halaman, field pendek dua kolom pada desktop dan satu kolom pada mobile.

```php
Section::make('Informasi Jabatan')
    ->columnSpanFull()
    ->columns(['default' => 1, 'lg' => 2])
    ->schema([
        TextInput::make('name')->label('Nama Jabatan')->required(),
        Toggle::make('active')->label('Aktif')->default(true),
        Textarea::make('description')->label('Keterangan')->columnSpanFull(),
    ]);
```

Jangan membuat seluruh field `columnSpanFull()`. Alamat/catatan panjang boleh full; field pendek berpasangan secara logis. Infolist memakai grid yang sama dan menambahkan section Audit Data untuk domain.

Field uang berlabel Indonesia, prefix Rp, nonnegatif, bilangan Rupiah bulat. Pastikan parser server menerima nilai kanonis tanpa pemisah ribuan; jika ada mask UI, normalisasikan sebelum validasi. Jangan menghitung nominal lewat float callback. ID/kode otomatis ditampilkan read-only dan tidak dipercaya dari request. Actor, total, dan status hasil proses bukan input bebas.

## 6. Spesifikasi per Resource

### 6.1 Jabatan — MsPosition

Form:

- Informasi Jabatan: kode otomatis/read-only, nama wajib, aktif, keterangan.
- Standar Penggajian: gaji pokok, tunjangan jabatan, potongan alpa per hari; wajib/nonnegatif, nilai nol diperbolehkan.

Table: kode, nama searchable, gaji pokok, tunjangan, tarif alpa, badge aktif, audit. Filter aktif dan recycle bin. Default urut kode.

Infolist: Informasi Jabatan, Standar Penggajian, Audit Data. Nominal memakai formatter Rupiah.

Action Admin: create/view/edit; nonaktif jika sudah dipakai. Soft delete hanya jika belum direferensikan karyawan atau transaksi. Restore Admin. Finance hanya List/View. Tidak ada force delete.

### 6.2 Karyawan — MsEmployee

Form:

- Identitas: kode otomatis, nama, jabatan, status aktif.
- Masa Kerja: tanggal masuk, tanggal keluar opsional; rentang tanggal valid.
- Kontak: email, telepon, alamat full width.
- Rekening: bank, nomor rekening string, nama pemilik; opsional.

Select jabatan memuat pilihan aktif. Pada edit, jabatan lama yang kini nonaktif tetap terlihat dengan keterangan; penggantinya harus aktif. Jangan membuat relasi inline tanpa izin kelola jabatan.

Table: kode/nama searchable, jabatan, tanggal masuk, aktif, audit. Filter jabatan dan aktif. Telepon/rekening menjadi kolom opsional tersembunyi default agar tidak memenuhi tabel.

Infolist: Identitas, Masa Kerja, Kontak, Rekening, Audit Data. View membaca data master terkini; ini berbeda dari slip snapshot.

Action Admin: CRUD sesuai referensi/soft delete, aktif/nonaktif. Finance List/View. Karyawan biasa tidak mengakses resource ini. Penghapusan ditolak jika ada akun atau histori terkait; gunakan nonaktif.

### 6.3 Rekap Absensi — TransAttendance

Form:

- Periode dan Karyawan: pemilih bulan/tahun, karyawan aktif; disimpan sebagai tanggal pertama bulan.
- Rekap Kehadiran: hari kerja, hadir, izin, sakit, alpa, catatan.
- Helper: tampilkan jumlah hari yang diinput dan pengingat bahwa jumlah harus sama dengan hari kerja.

Tidak memakai date picker yang membebaskan tanggal arbitrer. Bulan ditampilkan “Desember 2026”, nilai penyimpanan `2026-12-01`. Field angka bulat 0–31, hari kerja minimal satu. Karyawan/periode tidak boleh diubah setelah record dibuat; koreksi pasangan menggunakan hapus/pulihkan record sesuai unique dan aturan locking.

Table: periode, kode/nama karyawan, hadir, izin, sakit, alpa, hari kerja, indikator terkunci dari payroll terkait, audit. Filter periode dan karyawan; periode berjalan sebagai filter awal yang bisa diganti.

View: Periode dan Karyawan, Rekap Kehadiran, status sumber dipakai payroll bila ada, Audit Data. Admin tidak menerima nominal payroll melalui relasi header; indikator terkunci cukup.

Save/Delete/Restore memanggil service. Admin tidak boleh mengubah sumber yang terkait batch approved/paid. Finance baca saja. Tidak ada bulk edit/delete absensi agar pemeriksaan lock tetap sederhana.

### 6.4 Penggajian — TransPayrollHd

Halaman Create berjudul **Generate Penggajian**. Form hanya periode dan catatan. Tidak menginput manual kode, status, total, actor, atau detail gaji. Tampilkan aturan pemilihan karyawan dan peringatan bahwa rekap yang belum lengkap akan menolak seluruh proses.

Submit memanggil GeneratePayrollService yang membuat header beserta detail atomik. Berhasil diarahkan ke View batch untuk pemeriksaan. Jika batch draft terhapus sudah ada, arahkan ke pemulihan; jangan membuat batch kedua.

Table: kode searchable, periode, badge status, jumlah karyawan, total kotor, potongan, bersih, approved_at, payment_date, audit. Filter periode, status dan recycle bin draft. Tidak menyediakan editable column.

Infolist:

- Informasi Periode: kode, periode, status, catatan.
- Ringkasan Gaji: jumlah karyawan, total kotor, total potongan, total bersih.
- Pengesahan dan Pembayaran: pengesah/waktu, pencatat/waktu, tanggal pembayaran aktual.
- Audit Data: actor dan waktu create/update/delete.

Seluruh aksi di halaman View dibatasi Finance dan status; menu status bukan dropdown yang dapat diedit.

| Action | Tersedia saat | Form/konfirmasi |
| --- | --- | --- |
| Hitung Ulang | Draft | Jelaskan snapshot akan diperbarui, input bonus/potongan tetap dijaga |
| Ubah Catatan | Draft | Catatan saja |
| Sahkan Penggajian | Draft | Ringkasan jumlah karyawan/nominal; konfirmasi penguncian |
| Kembalikan ke Draft | Approved | Alasan wajib; belum dibayar |
| Tandai Dibayar | Approved | Tanggal aktual dan konfirmasi seluruh batch selesai dibayar |
| Hapus Draft | Draft | Konfirmasi soft delete header dan detail melalui service |
| Pulihkan Draft | Draft terhapus | Service memulihkan header/detail dan memeriksa sumber kembali |
| Cetak Rekap | Semua status | Judul/status terlihat; draft diberi penanda Draft |

Tidak ada bulk approve, bulk payment, dropdown status, atau penghapusan paid. Paid hanya menyediakan View, Cetak Rekap, dan akses PDF sesuai izin.

### 6.5 DetailsRelationManager

Terikat ke header; satu baris per slip. Tidak ada Create/Add/Delete/Attach/Detach bebas. Generate/Recalculate menentukan roster.

Table: kode/nama snapshot, jabatan snapshot, gaji pokok, tunjangan, bonus, potongan alpa, potongan tambahan, gaji bersih. Snapshot hari kerja/hadir/izin/sakit/alpa dapat ditampilkan pada modal detail, tidak harus seluruhnya menjadi kolom awal.

Action:

- Detail: seluruh snapshot absensi dan komponen, hasil perhitungan, catatan.
- Ubah Komponen: hanya pada draft, field bonus, other_deduction, other_deduction_notes, notes. Nilai lain read-only; service menghitung ulang detail dan header.
- Unduh Slip: Finance; draft/approved diberi status yang jelas, paid menjadi slip final.

Owner relation manager diambil server-side. Jangan menerima payroll_hd_id, employee_id, attendance_id, snapshot, actor atau total dari modal. Service memverifikasi detail benar-benar milik header yang dibuka.

### 6.6 Pengguna — User

List/Create/Edit; form nama, email login, password, role, employee_id opsional sesuai role, aktif. Employee_id wajib untuk role Karyawan dan unique. Password wajib pada create; pada edit kosong berarti tidak berubah. Hash melalui fasilitas Laravel; jangan menampilkan hash atau memasukkannya ke log.

Table: nama, email, role, karyawan terkait, aktif. Admin tidak memiliki aksi delete user; gunakan nonaktif. Tidak boleh menonaktifkan Admin aktif terakhir. Tidak ada toggle “super admin” atau editor izin bebas.

### 6.7 MyPayslips Page

Page tabel read-only dari TransPayrollDt dengan scope own employee dan header paid. Kolom periode, kode slip, gaji bersih; action Detail dan Unduh PDF. Detail memuat snapshot pendapatan/potongan/absensi. Filter periode saja; tidak ada pemilih karyawan atau total perusahaan.

Gunakan query yang sama batas kepemilikannya untuk tabel, detail dan download; Page permission saja tidak cukup. Finance yang terhubung karyawan memakai jalur pribadi yang sama, terpisah dari resource Finance global.

### 6.8 MyProfile Page

Infolist read-only data karyawan milik akun yang login: identitas, masa kerja, kontak, dan rekening. Isinya memakai `MsEmployeeInfolist::profileSections()`, sama dengan halaman detail karyawan tetapi tanpa Audit Data. Karyawan diambil dari akun, bukan dari parameter URL. Tidak ada tombol ubah atau hapus.

## 7. Audit, soft delete, action dan filter

Untuk table domain: Dibuat Oleh tampil default dengan tanggal sebagai deskripsi; Diubah Oleh dan Dihapus Oleh toggleable tersembunyi default. Eager-load createdBy/updatedBy/deletedBy. Infolist menampilkan pasangan actor/waktu dan placeholder “—” jika belum ada.

Pola kolom:

```php
TextColumn::make('createdBy.name')
    ->label('Dibuat Oleh')
    ->description(fn ($record) => $record->created_at?->format('d/m/Y H:i'));
```

Recycle bin memerlukan permission dan scope record yang sama dengan daftar normal. Restore absensi/payroll melalui service supaya pemeriksaan periode tetap berlaku. Child payroll dipulihkan konsisten bersama header. Query report/pribadi mengecualikan deleted header maupun deleted detail.

Berbeda dari template Sanitra, proyek ini tidak mempunyai ForceDeleteAction/ForceDeleteBulkAction atau bulk mutation umum. Filter soft delete hanya ditampilkan kepada actor yang dapat menghapus/memulihkan record tersebut.

## 8. Validasi dan pesan

- Pesan umum diterjemahkan terpusat; pesan bisnis menggunakan label yang terlihat, bukan nama kolom.
- Contoh: “Rekap absensi Desember 2026 untuk Anis belum tersedia.”, “Jumlah kehadiran harus sama dengan hari kerja.”, “Data sumber berubah. Hitung ulang dan periksa kembali sebelum mengesahkan.”
- ValidationException dipetakan ke field yang benar pada form/modal; DomainException ditampilkan sebagai notifikasi gagal.
- Jika transaksi gagal, modal tetap terbuka dan input pengguna dipertahankan. Jangan menampilkan notifikasi sukses dari hook yang sudah gagal.
- Cek server-side status/izin tetap wajib walaupun tombol invisible/disabled.

## 9. Kriteria selesai Resource

Resource dianggap siap saat label/slug benar, layout responsif, izin tiap actor teruji, audit otomatis tampil, semua mutasi transaksi melalui service, source locked tidak bisa diedit melalui request langsung, dan seluruh skenario terkait pada [testing.md](testing.md) lulus. Login custom, dashboard rumit, ekspor Excel dan upload lampiran tidak dibutuhkan untuk menuntaskan standar ini.
