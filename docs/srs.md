# Software Requirements Specification

Status: telah diimplementasikan; cakupan uji ada di [testing-results.md](testing-results.md). Scope: [prd.md](prd.md), schema: [database.md](database.md).

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Actor |
| --- | --- | --- |
| FR-01 | Login/logout dan penolakan akun nonaktif | Semua |
| FR-02 | Kelola akun, kaitkan karyawan, tetapkan satu role | Admin |
| FR-03 | Kelola jabatan beserta nominal standar | Admin |
| FR-04 | Kelola identitas, masa kerja, status aktif karyawan | Admin |
| FR-05 | Input/koreksi rekap absensi per karyawan per bulan | Admin |
| FR-06 | Lihat master dan rekap untuk pengecekan gaji | Finance |
| FR-07 | Generate satu batch payroll bulanan beserta snapshot detail | Finance |
| FR-08 | Edit bonus/potongan tambahan dan hitung ulang draft | Finance |
| FR-09 | Sahkan batch dan kunci sumber absensi | Finance |
| FR-10 | Kembalikan approved ke draft dengan alasan sebelum pembayaran | Finance |
| FR-11 | Catat seluruh batch dibayar dan tanggal pembayaran aktual | Finance |
| FR-12 | Lihat/cetak slip pribadi paid | Karyawan |
| FR-13 | Lihat seluruh slip dan rekap per periode | Finance |
| FR-14 | Catat actor, waktu, dan riwayat aksi bisnis | Sistem |

## 2. Aturan bisnis

| ID | Aturan |
| --- | --- |
| BR-01 | `period` selalu tanggal pertama bulan; periode absensi dan payroll harus sama |
| BR-02 | Satu rekap per employee/period, satu header per period, satu detail per header/employee |
| BR-03 | Jumlah hadir + izin + sakit + alpa = hari kerja; hari kerja 1–31 |
| BR-04 | Karyawan bergaji penuh: aktif, joined_at ≤ awal periode, resigned_at kosong atau ≥ akhir periode; jabatan aktif dan data lengkap |
| BR-05 | Karyawan dengan masa kerja sebagian periode dilaporkan sebagai belum didukung; tidak digaji penuh otomatis. Roster yang dihasilkan wajib ditampilkan untuk diperiksa |
| BR-06 | Generate tanpa karyawan atau dengan rekap belum lengkap ditolak atomik |
| BR-07 | Semua nominal nonnegatif dan Rupiah bulat; gaji bersih negatif ditolak |
| BR-08 | Bonus/potongan hanya diedit pada draft, alasan potongan tambahan positif wajib |
| BR-09 | Snapshot master/absensi tidak mengikuti perubahan sumber otomatis |
| BR-10 | Sumber yang berubah membuat draft perlu dihitung ulang; pengesahan menolak snapshot usang |
| BR-11 | Approved/paid mengunci detail dan absensi terkait, termasuk lewat request langsung |
| BR-12 | Approved → draft hanya Finance, sebelum dibayar, dengan alasan dan activity log; metadata persetujuan dikosongkan |
| BR-13 | Paid wajib menyimpan approved_by/at, paid_by/at dan payment_date; paid final |
| BR-14 | paid_at = waktu pencatatan; payment_date = tanggal aktual, tidak melewati tanggal hari ini dan tidak sebelum pengesahan |
| BR-15 | PDF/detail approved/paid membaca snapshot, bukan nilai master terkini |
| BR-16 | Akun Karyawan wajib employee_id, maksimal satu akun per karyawan |
| BR-17 | Akses pribadi hanya detail own employee dengan header paid; Finance boleh melihat seluruh slip sesuai izin |
| BR-18 | Master yang dipakai transaksi dinonaktifkan; FK membatasi hard delete; tidak ada force delete umum |
| BR-19 | Hanya draft payroll boleh soft delete/restore; pasangan unique tetap dipakai dan record dipulihkan, bukan diduplikasi |
| BR-20 | Transaksi dan row lock menjaga total/status dari request bersamaan; constraint DB menjaga unique |
| BR-21 | Actor audit berasal dari autentikasi atau actor console terkontrol, tidak dari form |

Absensi yang pernah disahkan lalu dikembalikan ke draft boleh dikoreksi lagi. Jika tidak ada payroll, rekap tetap dapat diedit Admin. Tidak ada perubahan nominal otomatis saat status disahkan atau dibayar.

## 3. Transisi status

| Dari | Aksi | Ke | Prasyarat |
| --- | --- | --- | --- |
| Belum ada | Generate | draft | Bulan valid, roster dan seluruh rekap lengkap |
| draft | Edit/hitung ulang | draft | Finance; total dihitung service |
| draft | Sahkan | approved | Minimal satu detail, snapshot sesuai sumber, total konsisten |
| approved | Kembalikan ke draft | draft | Finance, belum paid, alasan wajib |
| approved | Tandai dibayar | paid | Finance, pembayaran seluruh batch selesai, tanggal valid |
| paid | Semua mutasi | Ditolak | Tidak ada pembukaan kembali pada versi awal |

## 4. Kebutuhan nonfungsional

- UI dan validasi bahasa Indonesia, nominal format Indonesia; database/class berbahasa Inggris.
- Tampilan dapat dipakai di desktop dan layar kecil; login bawaan Filament, sidebar mengikuti tema yang ditetapkan.
- Otorisasi dilakukan server-side pada daftar, record, action, download dan widget.
- PDF slip bersifat privat, tidak ditaruh pada URL storage publik.
- Perubahan batch/detail/total/activity log bisnis harus konsisten dalam satu transaksi; kegagalan membatalkan keseluruhan mutasi.
- Daftar memakai pagination, pencarian, filter periode dan eager loading relasi yang dibutuhkan.
- Error tampil sebagai pesan singkat, tanpa query SQL, stack trace, password atau data pribadi pengguna lain.
- Cadangan database dan konfigurasi lingkungan disiapkan sebelum dipakai untuk data nyata.

## 5. Keterlacakan penerimaan

[testing.md](testing.md) memetakan pengujian ke FR dan BR. Scope baru yang memerlukan perubahan schema harus diperbarui pada PRD, SRS, dan database sebelum kode dibuat. Keputusan kebijakan yang masih berupa asumsi dicatat di PRD; dokumen ini menetapkan perilaku versi awal dengan asumsi tersebut.
