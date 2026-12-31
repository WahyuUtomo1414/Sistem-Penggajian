# Product Requirements: Sistem Informasi Penggajian

Status: rancangan awal 1 Desember 2026 yang kini telah diimplementasikan. Asumsi kebijakan gaji masih perlu dikonfirmasi dengan tempat penelitian. Acuan teknis: [database.md](database.md) dan [architecture.md](architecture.md).

## 1. Masalah dan tujuan

Penyusunan gaji secara manual membuat rekap absensi, perhitungan potongan, dan pencetakan slip harus dikerjakan berulang. Perubahan standar gaji juga berisiko membuat histori sulit ditelusuri jika nilai lama tidak disimpan.

Aplikasi membantu satu perusahaan menyusun penggajian bulanan dari rekap absensi, memeriksa nominal, mengesahkan batch, mencatat pembayaran, serta menyediakan slip pribadi. Masalah tersebut adalah dasar rancangan yang masih perlu dikonfirmasi lewat observasi/wawancara tempat penelitian, bukan hasil penelitian lapangan yang sudah dilakukan.

## 2. Pengguna

| Pengguna | Kebutuhan |
| --- | --- |
| Admin | Menjaga master karyawan/jabatan, akun, dan kelengkapan rekap absensi |
| Finance | Memproses gaji bulanan, memeriksa rincian, finalisasi dan laporan |
| Karyawan | Mengakses slip sendiri setelah pembayaran dicatat |

Finance berwenang mengesahkan hasil yang disiapkannya sendiri. Jika perusahaan membutuhkan persetujuan pemilik secara independen, role/alurnya perlu direvisi; tidak ditambahkan diam-diam pada versi awal.

## 3. Scope versi pertama

| Modul | Hasil yang diberikan |
| --- | --- |
| Autentikasi | Login bawaan Filament, logout, akun aktif, tiga role |
| Jabatan | Standar gaji pokok, tunjangan, dan tarif potongan alpa |
| Karyawan | Identitas, jabatan, masa kerja, dan rekening opsional |
| Absensi | Rekap hadir, izin, sakit, alpa, dan hari kerja per bulan |
| Penggajian | Generate massal, bonus/potongan, periksa snapshot, finalisasi |
| Pembayaran | Pencatatan satu batch sudah dibayar beserta tanggal aktual |
| Slip pribadi | Lihat dan unduh PDF gaji sendiri yang sudah dibayar |
| Laporan | Rekap periode, jumlah karyawan, gaji kotor, potongan, gaji bersih |
| Audit | Actor dan waktu pada data; activity log aksi bisnis |

Belum mencakup absensi harian/GPS/fingerprint, prorata, shift, lembur, perhitungan pajak/BPJS, pinjaman, transfer bank otomatis, cicilan pembayaran, aplikasi mobile, multi-perusahaan, atau komponen gaji dinamis. Laporan cetak dan slip PDF cukup; impor/ekspor Excel tidak menjadi syarat versi awal.

## 4. Alur pengguna

1. Admin menyiapkan jabatan, karyawan, akun, dan rekap absensi bulanan.
2. Finance memilih bulan lalu generate satu batch draft.
3. Sistem memeriksa kelengkapan rekap dan menyimpan snapshot per karyawan.
4. Finance menyesuaikan bonus/potongan, memeriksa rincian, lalu mengesahkan.
5. Setelah pembayaran dilakukan di luar aplikasi, Finance menandai seluruh batch dibayar.
6. Karyawan masuk untuk melihat dan mengunduh slip sendiri.

Jika sumber berubah saat batch masih draft, Finance harus menghitung ulang dan memeriksa hasil sebelum pengesahan. Batch paid bersifat final pada versi awal.

## 5. Prioritas dan kriteria keberhasilan

Semua modul pada scope merupakan kebutuhan inti, dengan sidebar custom dikerjakan setelah fungsi dan izin selesai.

- Satu bulan hanya mempunyai satu batch dan satu slip per karyawan di batch tersebut.
- Generate gagal seluruhnya jika rekap salah satu karyawan yang memenuhi kriteria belum lengkap.
- Hasil hitung sesuai contoh manual dan total batch sama dengan jumlah detail.
- Perubahan master tidak mengubah slip approved/paid.
- Karyawan tidak dapat membuka slip orang lain melalui URL, unduh, pencarian, atau agregat.
- PDF memuat periode, identitas snapshot, komponen, potongan dan gaji bersih.
- Tiga role dapat menyelesaikan alur utama tanpa harus melihat nama tabel atau istilah teknis.

Untuk skripsi, laporkan hasil pengujian fungsional dan perbandingan hitungan manual. Pengukuran waktu proses dan evaluasi pengguna dapat dilakukan jika ada responden/data; jangan menyatakan peningkatan efisiensi sebagai hasil sebelum diukur.

## 6. Asumsi yang perlu dikonfirmasi

Gaji sama untuk jabatan yang sama; izin/sakit tidak dipotong; tarif alpa ditetapkan perusahaan; karyawan bekerja sebulan penuh; pembayaran batch dilakukan sekaligus; Finance cukup sebagai pengesah. Database saat ini mendukung asumsi tersebut.
