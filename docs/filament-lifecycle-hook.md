# Lifecycle Hook Filament dan Service

Status: telah diimplementasikan. Ikuti [architecture.md](architecture.md) dan [filament-resource.md](filament-resource.md). Cuplikan adalah pola konseptual; kode aplikasi yang berlaku bila ada perbedaan.

## 1. Pembagian tanggung jawab

Filament mengumpulkan input, mengotorisasi, memanggil service, menangani exception dan memberi notifikasi. Service memvalidasi keadaan terkini, menjalankan transaksi, mengisi snapshot/metadata, menghitung, menyimpan, dan mengembalikan model hasil.

Observer tidak menjalankan generate gaji atau persetujuan otomatis. Trait audit tetap boleh memakai model event untuk actor. Total/status tidak berubah lewat callback UI atau observer berantai.

## 2. Pemetaan hook

| Lokasi | Hook/pola | Pemanggilan |
| --- | --- | --- |
| Create jabatan/karyawan | handleRecordCreation | Generate kode dan create dalam transaksi yang sama |
| Edit master | handleRecordUpdate | Validasi input dan simpan lewat Eloquent; audit actor otomatis |
| Create/Edit absensi | handleRecordCreation / handleRecordUpdate | SaveAttendanceService, dengan lock periode |
| Delete/Restore absensi | custom action / using callback sesuai API | Service yang memeriksa periode |
| Create payroll | handleRecordCreation | GeneratePayrollService; membuat header + seluruh detail |
| Ubah catatan payroll | Action action callback | UpdatePayrollNotesService; draft saja |
| Modal komponen detail | EditAction using callback | UpdatePayrollDetailService |
| Hitung ulang | Action action callback | RecalculatePayrollService |
| Sahkan | Action action callback | ApprovePayrollService |
| Kembali draft | Action action callback | ReturnPayrollToDraftService |
| Tandai dibayar | Action action callback | MarkPayrollPaidService |
| Hapus/pulihkan draft | Action khusus | DeletePayrollService / RestorePayrollService |

Jangan menyimpan header lewat default create lalu membuat detail di afterCreate tanpa transaksi yang melingkupinya. Jika generate detail gagal, header juga tidak boleh tersimpan. Generator kode berada dalam transaksi penyimpanan; jangan memesan nomor pada mount atau saat pengguna sekadar membuka form.

## 3. Pola service

```php
public function execute(TransPayrollHd $payroll): TransPayrollHd
{
    Gate::authorize('Approve:TransPayrollHd', $payroll);

    return DB::transaction(function () use ($payroll) {
        // 1. Lock periode, header dan sumber sesuai architecture.md.
        // 2. Baca ulang header dan status setelah lock.
        // 3. Validasi draft, roster, snapshot dan total.
        // 4. Isi approved_by/approved_at dan status approved.
        // 5. Simpan via Eloquent, catat log bisnis di transaksi ini.
        // 6. Return model hasil yang telah dimuat ulang.
    });
}
```

Kode di atas bukan implementasi siap jalan: validasi dan body wajib diisi sesuai kontrak. Service tidak mengembalikan false/null untuk penolakan. Gunakan exception yang dapat diterjemahkan UI. Izin dan input actor diperiksa dari session/actor tepercaya, bukan ID dari browser.

Perhitungan murni di PayrollCalculator; menyimpan detail dan total dikerjakan service. Pembuatan PDF tidak menjadi bagian transaksi penyimpanan gaji. Notifikasi UI sukses dikirim setelah service kembali, sehingga transaksi sudah commit.

## 4. Relation manager

Closure action mengambil owner record server-side, lalu service membaca ulang detail di bawah header tersebut. `using(...)` mengganti jalur simpan bawaan action; jangan memanggil default save lagi sesudah service.

Field modal komponen hanya bonus, potongan tambahan, alasan dan catatan. Preview angka boleh ditampilkan tetapi hasil final selalu dihitung server. Reopen modal setelah kegagalan tidak boleh menghilangkan input Finance.

## 5. Penanganan error

Trait UI `NotifiesServiceErrors` dapat dipakai untuk konsistensi, terpisah dari trait audit model.

- `ValidationException`: pada form utama petakan nama field ke state path (misal `data.period`); pada modal petakan ke path action yang benar. Jika error bersifat lintas field atau tidak punya field yang cocok, tampilkan notifikasi bermakna.
- `DomainException`: tampilkan pesan bisnis singkat, bukan trace; hentikan lifecycle save/action.
- Exception tak terduga: log server dengan context ID seperlunya, tampilkan pesan umum, jangan dianggap sukses.
- Pada Page Create/Edit, gunakan mekanisme halt versi Filament yang terpasang setelah notifikasi agar proses tidak diteruskan.
- AuthorizationException tetap mengikuti penolakan otorisasi; jangan ditangkap menjadi sukses atau pesan validasi biasa.

Jangan menangkap seluruh Throwable lalu return record lama seolah penyimpanan berhasil. Uji pada Create, Edit, modal relation manager dan custom action; path state dapat berbeda.

## 6. Delete dan restore draft

Header serta detail disoft-delete bersama dalam satu transaksi; approved/paid ditolak. Restore memulihkan himpunan detail batch yang sama, tidak membuat ulang row dengan unique key baru. Sesudah restore, payroll tetap draft dan sumber diperiksa; jika usang, UI meminta hitung ulang sebelum sah.

Sinkronisasi roster ketika hitung ulang harus membedakan detail aktif, terhapus dan keluar roster. Jika memilih hard delete khusus detail draft sebagai strategi sinkronisasi internal, lakukan hanya pada service, setelah memeriksa header draft, tanpa mengekspos force delete UI.

## 7. Daftar pemeriksaan

- Tidak ada business logic transaksi di schema form/table.
- Setiap mutasi memiliki transaction, otorisasi dan pemeriksaan status terkini.
- Audit model tidak dilewati mass update/query builder.
- Save absensi dan generate/approve memakai lock periode yang sama.
- Unique violation ditangani sebagai konflik yang dapat dipahami pengguna.
- Tidak ada success toast/redirect ketika service gagal.
- Login dan komponen bawaan Filament tidak disalin/diubah untuk menjalankan service payroll.
