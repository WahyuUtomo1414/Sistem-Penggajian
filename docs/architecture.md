# Arsitektur Aplikasi Penggajian

Status: pola arsitektur telah diimplementasikan; hasil dan batas pengujian ada di [testing-results.md](testing-results.md). Scope [prd.md](prd.md), schema [database.md](database.md).

## 1. Prinsip

Gunakan monolit Laravel dengan satu panel Filament. Tidak membutuhkan repository layer, API terpisah, microservice, event bus atau antrean untuk alur payroll versi awal. UI memanggil service secara eksplisit; service menyimpan perubahan melalui Eloquent di dalam transaksi.

| Layer | Tanggung jawab | Batas |
| --- | --- | --- |
| Filament | Form, tabel, infolist, modal dan notifikasi | Tidak menghitung/mengubah status sendiri |
| Policy/Gate | Izin actor dan kepemilikan record | Tidak cukup hanya menyembunyikan menu |
| Service | Validasi bisnis, snapshot, perhitungan, transaksi dan lock | Tidak mengimpor class UI Filament |
| Model | Relasi, cast, scope, audit dan guard invariant | Tidak mengorkestrasi alur payroll multi-step |
| Enum | Role, kode status, prefix kode | Tidak query DB atau menyimpan data |
| Support | Formatter dan kalkulasi murni | Tidak memiliki side effect |
| Blade PDF | Menampilkan snapshot slip | Tidak menghitung ulang payroll |

## 2. Struktur direktori

```text
app/
  Enums/
    RoleName.php
    PayrollStatus.php
    AutoCodePrefix.php
  Models/
    BaseDomainModel.php
    BaseMasterModel.php
    BaseTransactionModel.php
    User.php
    MsPosition.php
    MsEmployee.php
    MsStatus.php
    SysCodeSequence.php
    TransAttendance.php
    TransPayrollHd.php
    TransPayrollDt.php
  Traits/
    AuditedBySoftDelete.php
    MasterTableColumns.php
    TransactionTableColumns.php
    NotifiesServiceErrors.php
  Services/
    Master/MasterLifecycleService.php
    Master/SaveEmployeeService.php
    Master/SavePositionService.php
    Attendance/SaveAttendanceService.php
    Attendance/DeleteAttendanceService.php
    Attendance/RestoreAttendanceService.php
    Payroll/GeneratePayrollService.php
    Payroll/PayrollPdfDataService.php
    Payroll/PayrollReportService.php
    Payroll/PayrollRosterResolver.php
    Payroll/RecalculatePayrollService.php
    Payroll/UpdatePayrollDetailService.php
    Payroll/UpdatePayrollNotesService.php
    Payroll/ApprovePayrollService.php
    Payroll/ReturnPayrollToDraftService.php
    Payroll/MarkPayrollPaidService.php
    Payroll/DeletePayrollService.php
    Payroll/RestorePayrollService.php
    Shared/GenerateCodeService.php
    Shared/PayrollPeriodLockService.php
    User/SaveUserService.php
  Support/
    PayrollCalculator.php
    MoneyFormatter.php
  Policies/
  Filament/
    Resources/
    Pages/
      ActivityLog.php
      MyPayslips.php
      MyProfile.php
      PayrollReport.php
    Support/
      MasterLifecycleActions.php
    Widgets/
  Http/Controllers/PayrollPdfController.php
  Providers/Filament/DashboardPanelProvider.php
database/
  migrations/
  seeders/
resources/
  views/pdf/
  css/filament/dashboard/theme.css
```

Struktur di atas mengikuti kode saat ini. Detail struktur Resource ada pada [filament-resource.md](filament-resource.md).

## 3. Base model: satu tempat untuk audit

Pewarisan:

```text
Illuminate\Database\Eloquent\Model
  └── BaseDomainModel (abstract: audit + soft delete)
       ├── BaseMasterModel (abstract: cast active)
       │    ├── MsPosition
       │    ├── MsEmployee
       │    └── MsStatus
       └── BaseTransactionModel (abstract: tanpa active)
            ├── TransAttendance
            ├── TransPayrollHd
            └── TransPayrollDt
```

Contoh kontrak yang disederhanakan; kode aktual ada di `app/Models`:

```php
abstract class BaseDomainModel extends Model
{
    use AuditedBySoftDelete;
    use SoftDeletes;

    protected $guarded = ['id', 'created_by', 'updated_by', 'deleted_by'];
}

abstract class BaseMasterModel extends BaseDomainModel
{
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}

abstract class BaseTransactionModel extends BaseDomainModel
{
    // Transaksi tidak otomatis mempunyai status_id atau active.
}

class MsPosition extends BaseMasterModel
{
    protected $table = 'ms_position';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'basic_salary' => 'decimal:6',
            'position_allowance' => 'decimal:6',
            'absence_deduction_per_day' => 'decimal:6',
        ]);
    }
}
```

Contoh sengaja menghilangkan namespace/import; saat implementasi class dipisahkan per file dan memakai import yang benar. Child master wajib menggabungkan `parent::casts()` agar cast `active` tidak hilang. `User` tetap mewarisi `Authenticatable`, bukan BaseDomainModel. Tabel sequence dan model paket mengikuti kebutuhan sendiri.

Tidak ada tabel `base_model`, `base_master`, atau `base_transaction`. Base model tidak otomatis membuat kolom, primary key, atau FK.

## 4. Trait migration dan audit

| Trait | Dipakai pada | Kontrak |
| --- | --- | --- |
| MasterTableColumns | Migration master | active, audit user, timestamps, softDeletes |
| TransactionTableColumns | Migration transaksi | Audit, timestamps, softDeletes; status opsional |
| AuditedBySoftDelete | BaseDomainModel | Mengisi actor via event model, relasi audit |

`addAuditColumns($table)` pada migration transaksi menambah status_id; absensi/detail memakai `withStatus: false`. Header memakai status; jangan deklarasikan dua kali. ID dan semua kolom bisnis tetap ditulis migration konkret.

### 4.1 Perilaku audit yang diikuti

Trait Sanitra yang ditunjuk pemilik dibaca langsung. Perilaku acuannya:

- Creating mengisi created_by jika kosong.
- Updating mengisi updated_by; input UI tidak boleh menentukan actor.
- Soft delete menyimpan deleted_by menggunakan saveQuietly sebelum penghapusan lunak.
- Restore mengosongkan deleted_by; pemulihan merupakan aksi terotorisasi dan juga dicatat dalam activity log.
- Relasi `createdBy`, `updatedBy`, `deletedBy` dan accessor creator/updater/deleter tersedia untuk tabel dan infolist.
- Web tanpa actor login ditolak. Console tanpa login memakai fallback ID 1 pada acuan kode Sanitra, berbeda dari penjelasan lama Sanitra yang menyatakan selalu melempar exception.

Saat mengadaptasi, pertahankan pola ini dengan pemeriksaan bahwa actor console benar-benar ada. Lebih baik seeder/command memasang actor eksplisit. Akun bootstrap dibuat sebelum domain; jangan membuat user fiktif hanya untuk meloloskan audit. Restore juga merekam actor melalui log aksi, karena deleted_by akan kosong lagi.

Audit dan timestamp bukan pengganti log histori. Jangan memakai query builder mass update/delete untuk model domain yang membutuhkan event audit. `forceDelete` tidak diekspos pada UI. Kolom actor/status/total difilter dari request, bukan mengandalkan guarded saja.

## 5. Enum dan status

- `RoleName`: Admin=`admin`, Finance=`finance`, Employee=`employee`.
- `PayrollStatus`: Draft=`draft`, Approved=`approved`, Paid=`paid`; menyediakan label dan warna badge.
- `AutoCodePrefix`: jabatan JOB, karyawan EMP, payroll PAY.

Header mempunyai relasi `status()` ke ms_status. Jangan cast status_id ke enum string: nilainya ID numerik. Service mencari status berdasarkan `(type = payroll, code = nilai enum)`, tanpa hardcode ID hasil seeding.

## 6. Service, transaksi, dan lock

Entry point service berbentuk `execute(...)`. Input tervalidasi, actor terotorisasi dan model/periode menjadi parameter; service membaca ulang record terkini setelah lock.

- Buat/update snapshot, hitung detail, jumlahkan header, dan catat activity log bisnis di transaksi yang sama.
- Semua perubahan status diperiksa ulang dalam service walau tombol sudah dibatasi UI.
- `ValidationException` untuk input dengan nama field; `DomainException` untuk keadaan bisnis yang menolak aksi.
- Unique constraint adalah pengaman terakhir, dan error duplikasi diterjemahkan menjadi pesan Indonesia.
- Counter kode menggunakan row lock, bukan `MAX + 1`.

### 6.1 Lock periode dan konflik request

Header belum ada saat generate pertama. Karena itu lock header saja tidak cukup untuk menyinkronkan generate dengan penyimpanan absensi.

Gunakan `PayrollPeriodLockService` yang mengunci baris sequence `PAY + tahun + bulan` dalam transaksi caller; penguncian tidak selalu menaikkan counter. Jika baris belum ada, buat secara aman dengan constraint unique. Transaksi service tulis diulang sampai 3 kali bila MySQL melaporkan deadlock. Ini memakai tabel yang sudah direncanakan, tanpa tabel lock tambahan.

Urutan mutasi payroll/absensi: **lock periode → lock header jika ada → sumber karyawan/jabatan/absensi sesuai urutan ID → detail**. Request lain pada periode sama menunggu, lalu membaca ulang status. Perubahan master menyimpan row lewat transaksi; pengesahan memeriksa ulang sumber dengan locking read sehingga perubahan nominal yang mendahului pengesahan terdeteksi. Konsistensi roster saat ada penambahan/perubahan masa kerja bersamaan wajib dicakup pemeriksaan implementasi dan uji konkurensi, bukan diasumsikan aman hanya dari lock header.

Generate memilih roster yang memenuhi BR-04/05; approve membandingkan roster dan semua snapshot terhadap sumber terkini. Recalculate mempertahankan input Finance pada detail yang tetap masuk roster dan menampilkan perubahan anggota batch. Jangan menggunakan hash saja tanpa mendefinisikan kolom apa yang dibandingkan.

## 7. Perhitungan dan PDF

Kontrak nominal aktual: `MoneyFormatter::normalizeWholeRupiah()` hanya menerima digit dari input pengguna (tanpa titik/koma/pemisah ribuan). Kalkulator membaca angka internal lewat `normalizeCanonicalRupiah()`, yang menerima string decimal database dengan enam nol di belakang titik. Kedua jalur dipisahkan agar input `1.000` tidak ambigu.

Hapus/pulihkan master jabatan/karyawan memakai `MasterLifecycleService`: otorisasi ulang setelah row lock, pemeriksaan status terhapus, perubahan data dan activity log dalam satu transaction. `Filament/Support/MasterLifecycleActions` hanya menghubungkan action UI ke service dan menampilkan penolakan bisnis.

`PayrollCalculator` adalah fungsi murni: tidak query DB, tidak mengubah model. Input berasal dari snapshot, output komponen dan total. Strategi aritmetika final: **integer 64-bit Rupiah bulat** tanpa `float`, dengan batas input `MoneyFormatter::MAX_RUPIAH = 999.999.999.999` per komponen (aman dari overflow hingga `PHP_INT_MAX` pada PHP 64-bit) dan hasil kanonis disimpan pada kolom `decimal(20,6)` dengan enam nol desimal. Validasi menolak nilai negatif dan pecahan.

Controller PDF memeriksa session, active user, permission dan ownership; data diambil dari snapshot. Jangan menyediakan PDF lewat storage public. Rendering hanya memformat angka; formula tidak diulang di Blade.

## 8. Kesederhanaan dan paket

Target: Laravel dari repo yang ada, Filament satu panel, MySQL untuk deployment, Spatie Permission, integrasi Shield bila kompatibel, activity log, dan renderer PDF. Versi final harus diperiksa dari composer.lock dan dokumentasi resmi saat implementasi. Tidak memasang dependency pada tahap dokumentasi ini.

Development boleh memakai SQLite untuk demonstrasi dasar, tetapi pengujian unique/concurrency/locking final harus memakai MySQL target karena perilaku locking berbeda. Satu panel cukup; Karyawan memakai Page pribadi tanpa hak resource payroll umum.
