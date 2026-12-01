# Task 01 — Base Model dan Trait Audit

Status: [~] Terimplementasi (menunggu verifikasi browser pada Task 04–05). Dependensi: 00.

## Tujuan

Menyatukan audit/soft delete pada base model, serta kolom umum pada trait migration. Tidak membuat tabel basemodel.

## Acuan

[architecture.md §3–4](../architecture.md), [database.md §3](../database.md). Pola trait Sanitra yang sudah ditelaah menjadi referensi, bukan dependency runtime ke repo lain.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Models/BaseDomainModel.php` | Abstract Eloquent model, audit + SoftDeletes, guard actor |
| `app/Models/BaseMasterModel.php` | Turunan domain, cast active boolean |
| `app/Models/BaseTransactionModel.php` | Turunan domain tanpa memaksakan active/status |
| `app/Traits/AuditedBySoftDelete.php` | Pengisian actor, relasi dan accessor audit |
| `app/Traits/MasterTableColumns.php` | active, FK audit, timestamps, softDeletes |
| `app/Traits/TransactionTableColumns.php` | Audit dan status_id opsional via withStatus |

## Langkah kerja

1. Buat pewarisan sesuai architecture; User tetap Authenticatable, bukan BaseDomainModel.
2. Adaptasi trait audit: actor create/update/delete/restore, createdBy/updatedBy/deletedBy, serta accessor nama.
3. Web tanpa login harus ditolak. Console fallback ID 1 hanya boleh dipakai jika user tersebut ada; seeder sebaiknya memasang actor eksplisit.
4. Lindungi kolom actor dari mass assignment request; jangan mempercayai nilai actor dari form.
5. Pastikan saveQuietly pada delete/restore tidak menyebabkan recursive event atau menghilangkan log aksi yang diperlukan.
6. Buat trait migration dengan FK users; status_id hanya bila diminta. ID dan kolom bisnis tetap di migration konkret.
7. Child master menggabungkan parent casts; jangan memasang ulang audit/soft delete di semua child.

## Verifikasi dan kriteria selesai

Task fondasi ini belum mempunyai UI sendiri. Verifikasi audit lewat create/edit/delete/restore Resource pada task 04–09 setelah tersedia; tinjauan kode/struktur file boleh dilakukan lebih dulu, tetapi bukan bukti pengujian perilaku. Jangan membuat unit test atau feature test backend.

- [ ] Create/update mengisi actor yang benar.
- [ ] Soft delete mengisi deleted_by; restore mengosongkannya.
- [ ] Web anonim tidak dapat menulis domain; console actor yang tidak valid tidak lolos.
- [ ] Input created_by/updated_by/deleted_by tidak dapat memalsukan actor.
- [ ] Master mempunyai active, transaksi detail tidak otomatis mempunyai status/active.
- [ ] Tidak ada tabel atau migration bernama base_model; fixture tes tidak menyentuh DB development.

## Di luar task

Mengisi schema bisnis lengkap, log aktivitas bisnis dan resource Filament.
