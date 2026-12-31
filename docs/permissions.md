# Role dan Permission

Status: telah diimplementasikan melalui policy dan `RolePermissionSeeder`. Acuan: [srs.md](srs.md), [database.md](database.md).

## 1. Role tetap

| Nilai | Label | Tugas |
| --- | --- | --- |
| admin | Admin | Master, pengguna, dan absensi |
| finance | Finance | Penggajian, pembayaran, slip dan laporan |
| employee | Karyawan | Slip pribadi yang paid |

Gunakan Spatie Permission dan policy. Shield boleh dipakai untuk membantu generate policy/permission, dengan versi kompatibel yang diverifikasi saat implementasi. Tidak ada super admin atau global Gate::before yang mengizinkan Admin ke semua modul.

Satu akun satu role. UI hanya memilih tiga role yang disediakan. Matriks di sini adalah izin tetap; tidak menyediakan editor role/permission bebas pada versi pertama. Admin merupakan operator tepercaya karena bisa mengganti role; semua perubahan role dicatat, dan Admin tidak boleh menonaktifkan/menghapus hak Admin terakhir yang aktif.

## 2. Matriks resource

| Resource | Admin | Finance | Karyawan |
| --- | --- | --- | --- |
| Pengguna | List/create/edit, aktif/nonaktif, assign role | Tidak | Tidak |
| Jabatan | List/view/create/edit, nonaktif, delete/restore jika belum dipakai | List/view | Tidak |
| Karyawan | List/view/create/edit, nonaktif, delete/restore jika belum dipakai | List/view | Tidak |
| Rekap absensi | List/view/create/edit/delete/restore jika belum terkunci | List/view | Tidak |
| Payroll header/detail | Tidak | List/view dan aksi bisnis sesuai status | Tidak |
| Data Saya | View data sendiri jika employee_id terisi | View data sendiri jika employee_id terisi | View data sendiri |
| Slip Gaji Saya | Tidak kecuali kelak ditetapkan akses pribadi | Ya jika employee_id terisi | Ya |
| Laporan | Tidak | Lihat/cetak | Tidak |
| Activity log | Perubahan master, absensi, akun; tanpa payload payroll | Aksi payroll milik domain Finance | Tidak |
| Status / sequence | Tidak ada menu edit | Tidak ada menu edit | Tidak |

Data Finance yang boleh dilihat pada resource master mencakup standar gaji, rekening, dan rekap yang diperlukan untuk payroll. Akun/password/role tidak termasuk. Data Saya tidak memakai permission khusus: halaman hanya membaca karyawan milik akun yang login, tanpa ubah atau hapus. Karyawan tidak mendapat list master karyawan dan tidak dapat menjelajah slip rekan kerja.

## 3. Permission bisnis

Nama berikut adalah konvensi proyek yang perlu diselaraskan dengan generator Shield versi terpasang, bukan klaim bahwa izin sudah dibuat.

| Permission | Actor | Kondisi tambahan |
| --- | --- | --- |
| Generate:TransPayrollHd | Finance | Periode belum memiliki batch aktif, input lengkap |
| Recalculate:TransPayrollHd | Finance | Draft |
| UpdateDetail:TransPayrollHd | Finance | Draft, detail milik header |
| Approve:TransPayrollHd | Finance | Draft, snapshot valid |
| ReturnToDraft:TransPayrollHd | Finance | Approved, belum paid, alasan wajib |
| MarkPaid:TransPayrollHd | Finance | Approved, tanggal pembayaran valid |
| Delete:TransPayrollHd | Finance | Draft saja |
| Restore:TransPayrollHd | Finance | Record terhapus dan draft saja |
| Download:TransPayrollDt | Finance | Record boleh dilihat; draft PDF ditandai Draft |
| Access:MyPayslips | Karyawan, Finance dengan employee_id | Hanya own employee dan paid |
| Access:PayrollReport | Finance | Scope payroll |
| AssignRole:User | Admin | Satu dari tiga role; tidak menghilangkan Admin aktif terakhir |

Tidak menyediakan ForceDelete atau bulk approval/payment. Permission CRUD tidak otomatis memberikan izin transisi bisnis. Download pribadi memeriksa ownership dan paid meski tidak menggunakan permission Download global Finance.

## 4. Titik penegakan

1. `canAccessPanel`: user aktif; role dikenali; role employee wajib memiliki employee_id valid.
2. Resource/Page/Widget: policy atau permission untuk akses daftar dan halaman.
3. Query: scope kepemilikan diterapkan sebelum pencarian, pagination, jumlah, atau agregat.
4. Record/action: cek permission dan record yang diminta sebelum memanggil service.
5. Service mutasi: cek kembali izin actor serta status di dalam transaction.
6. Route PDF/print: middleware auth dan policy record, bukan hanya parameter ID.

Payroll detail dari header lain tidak boleh disisipkan melalui modal relation manager. Jika akses ditolak, gunakan 403 atau 404 secara konsisten tanpa membocorkan identitas pemilik slip.

## 5. Activity log dan data sensitif

Log Finance dapat memuat ID batch, perubahan status, actor, alasan pembukaan kembali, dan total seperlunya. Admin tidak menerima payload nominal payroll lewat halaman log. Jangan merekam password, token, session, atau keseluruhan request. Record audit actor boleh ditampilkan tanpa memberikan akses ke resource User.
