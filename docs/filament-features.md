# Fitur Pendukung Filament

Status: rancangan. Fitur inti Resource ada di [filament-resource.md](filament-resource.md).

## 1. Dashboard sederhana per role

| Role | Isi |
| --- | --- |
| Admin | Jumlah karyawan aktif dan kelengkapan absensi periode yang dipilih |
| Finance | Status batch, jumlah karyawan digaji, total gaji bersih periode terpilih |
| Karyawan | Slip paid terbaru milik sendiri dan tautan riwayat pribadi |

Tidak perlu chart kompleks. Widget memakai izin dan query scope masing-masing; jangan memuat total payroll perusahaan lalu menyembunyikannya di Blade untuk Karyawan. Widget Admin tidak memuat nominal payroll.

## 2. Slip PDF

PDF dirender dari snapshot trans_payroll_dt dan metadata header. Endpoint terautentikasi memeriksa izin record. Finance dapat mencetak semua status dengan label status; Karyawan hanya own employee dengan header paid.

Isi minimum:

- Nama aplikasi/perusahaan dari konfigurasi, judul Slip Gaji, nomor slip dan periode.
- Nomor/nama karyawan serta jabatan snapshot.
- Rekap hari kerja, hadir, izin, sakit dan alpa.
- Gaji pokok, tunjangan, bonus, total pendapatan.
- Tarif/total potongan alpa, potongan tambahan beserta keterangan, total potongan.
- Gaji bersih, status, tanggal pembayaran jika ada.

Draft diberi penanda **DRAFT — Belum Disahkan**; approved diberi **Disahkan — Belum Dicatat Dibayar**; paid menjadi slip final. Tidak membuat tanda tangan digital palsu atau menganggap status paid sebagai bukti transfer bank.

Path target Blade: `resources/views/pdf/payslip.blade.php` dan partial bersama untuk header/footer bila diperlukan. Renderer PDF yang kompatibel dipilih saat implementasi. File tidak disimpan di storage public. Nama unduhan menggunakan nomor slip yang disanitasi, tanpa memasukkan input nama file bebas.

## 3. Laporan penggajian

Page Finance memiliki filter periode dan status. Default ke bulan berjalan, dengan empty state jika batch belum ada. Baris laporan dari detail aktif dengan header aktif; tampilkan kode/nama snapshot, pendapatan, potongan dan gaji bersih, dengan footer total.

Judul laporan menyebut periode dan status. Payroll paid dihitung sebagai penggajian yang sudah dicatat dibayar, approved sebagai belum dibayar, draft sebagai rencana. Jangan mencampurkan seluruh status menjadi “pengeluaran aktual”. Cetak rekap wajib mengikuti filter dan scope yang sama dengan layar. PDF rekap cukup untuk versi awal; ekspor Excel dan email otomatis ditunda.

## 4. Activity log

Gunakan pola paket activity log Sanitra, bukan membuat tabel histori custom untuk setiap model. Log bisnis dicatat eksplisit oleh service di transaksi yang sama.

| Event | Context minimum |
| --- | --- |
| Master/absensi dibuat, diubah, dihapus, dipulihkan | Actor, jenis record, ID, kolom relevan |
| User/role diubah | Actor, subject user, perubahan role/status; tanpa password/token |
| Payroll generated/recalculated | Actor, ID header, periode, jumlah detail, perubahan roster |
| Payroll approved/returned_to_draft/paid | Actor, waktu, status sebelum/sesudah, alasan jika kembali draft |
| Payroll draft deleted/restored | Actor, batch, jumlah detail terdampak |

Admin hanya melihat log master/absensi/akun; Finance log payroll. Log tidak dapat diedit/dihapus lewat panel. Trait audit mencatat actor terakhir, activity log mencatat kejadian; keduanya punya fungsi berbeda.

## 5. Notifikasi dan empty state

Gunakan notifikasi UI bawaan Filament setelah commit. Tidak membutuhkan email, queue notifikasi atau WhatsApp. Pesan harus menyebut hasil konkret: “Penggajian Desember 2026 untuk 10 karyawan berhasil dibuat.”

Empty state pribadi: “Belum ada slip gaji yang sudah dibayar.” Empty state absensi memberi tautan tambah jika actor berhak. Error sumber berubah memberi arah ke Hitung Ulang, bukan pesan SQL mentah.
