# Panduan Pengguna Sistem Informasi Penggajian

Panduan singkat ini menjelaskan alur operasional utama untuk ketiga peran pengguna pada panel `/dashboard`.

## 1. Peran Admin (`admin`)
1. **Master Jabatan (`/dashboard/positions`)**: tambahkan/ubah nama jabatan, gaji pokok, tunjangan jabatan, dan tarif potongan alpa per hari (Rupiah bulat nonnegatif). Jika jabatan sudah dipakai karyawan, gunakan tombol nonaktif (`Aktif = false`) alih-alih menghapus.
2. **Master Karyawan (`/dashboard/employees`)**: lengkapi nama, jabatan aktif, tanggal masuk, tanggal keluar (opsional), kontak, dan rekening bank. Kode karyawan (`EMP0001`, dst.) dibuat otomatis saat disimpan.
3. **Pengguna (`/dashboard/users`)**: buat akun login, tetapkan satu peran (`Admin`, `Finance`, atau `Karyawan`), dan kaitkan `Karyawan Terkait` (wajib untuk peran `Karyawan`, 1 karyawan maksimal 1 akun). Akun tidak dihapus melainkan dinonaktifkan; sistem menolak menonaktifkan/mengubah peran Admin aktif terakhir.
4. **Rekap Absensi (`/dashboard/attendance`)**: pilih `Periode Bulan` dan `Karyawan`, lalu isi `Hari Kerja` (1–31), `Hadir`, `Izin`, `Sakit`, dan `Alpa`. Total `Hadir + Izin + Sakit + Alpa` wajib sama dengan `Hari Kerja`. Rekap yang sudah dikunci oleh batch penggajian berstatus **Disahkan** atau **Dibayar** bertanda `Terkunci` dan tidak dapat diubah/dihapus.
5. **Riwayat Aktivitas (`/dashboard/activity-logs`)**: menampilkan catatan aktivitas Master Data, Absensi, dan Pengguna (tanpa data nominal payroll).

## 2. Peran Finance (`finance`)
1. **Generate Batch Penggajian (`/dashboard/payrolls/create`)**: pilih bulan periode lalu simpan. Sistem otomatis menyusun batch **Draft** untuk seluruh karyawan aktif bergaji penuh. Jika ada satu saja rekap absensi belum lengkap, seluruh proses ditolak agar data tetap konsisten.
2. **Periksa & Ubah Komponen (`/dashboard/payrolls/{id}`)**: klik **Detail** untuk melihat snapshot absensi & gaji, atau **Ubah Komponen** (khusus status **Draft**) untuk mengisi `Bonus`, `Potongan Tambahan`, dan `Alasan Potongan Tambahan` (wajib jika potongan > Rp0).
3. **Menangani Perubahan Sumber (`Hitung Ulang`)**: jika Admin mengubah master gaji atau absensi saat batch masih **Draft**, klik **Hitung Ulang** untuk menyegarkan snapshot tanpa menghilangkan input bonus/potongan karyawan yang tetap masuk roster. Pengesahan akan menolak batch yang snapshot-nya usang.
4. **Pengesahan & Pengembalian ke Draft**:
   - Klik **Sahkan Penggajian** untuk mengunci rincian slip dan rekap absensi periode tersebut (`Disahkan`).
   - Sebelum dibayar, jika perlu koreksi, klik **Kembalikan ke Draft** dengan mengisi **Alasan Pengembalian** (wajib).
5. **Menandai Dibayar**: setelah pembayaran seluruh karyawan selesai di luar aplikasi, klik **Tandai Dibayar** dan isi **Tanggal Pembayaran Aktual** (tidak boleh di masa depan atau sebelum tanggal pengesahan). Status **Dibayar** bersifat final.
6. **Menangani Draft Terhapus**: batch **Draft** yang dihapus masuk ke filter `Draft Terhapus` dan dapat dipulihkan lewat tombol **Pulihkan** tanpa membuat duplikasi periode.
7. **Laporan & Cetak PDF (`/dashboard/payroll-report`)**: pilih periode dan status (`Dibayar`, `Disahkan`, `Draft`, atau `Semua Status`), lalu klik **Cetak Rekap PDF**.

## 3. Peran Karyawan (`employee`)
1. Masuk ke `/dashboard` — widget **Dasbor** menampilkan slip gaji terbaru yang sudah berstatus **Dibayar**.
2. Buka menu **Slip Gaji Saya (`/dashboard/my-payslips`)** untuk melihat daftar slip pribadi yang sudah dibayar, membuka modal **Detail**, atau mengunduh **PDF Slip Gaji** privat.
3. Slip berstatus **Draft**/**Disahkan** dan slip milik karyawan lain tidak dapat dilihat maupun diunduh.

## Batasan Versi Pertama
Versi awal belum mencakup absensi harian/GPS/fingerprint, perhitungan prorata masuk/keluar tengah bulan, lembur, pajak PPh 21, BPJS, pinjaman/kasbon, transfer bank otomatis, maupun pembayaran parsial.
