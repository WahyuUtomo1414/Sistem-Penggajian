# Rencana Pengujian dan Penerimaan

Status: rencana cakupan pengujian. Sebagian skenario pernah diuji sebelum perbaikan; hasil historis ada di [testing-results.md](testing-results.md). Full flow setelah commit 45c5b8b masih pending. Daftar langkah, variasi yang belum tercatat dan checklist pelaksanaan ada di [testing-checklist.md](testing-checklist.md). Acuan [srs.md](srs.md).

## 1. Strategi

Sesuai keputusan pemilik, **pengujian dilakukan lewat browser saja**: manual/black-box atau otomatisasi browser bila diperlukan. Jangan membuat atau menjalankan unit test, feature test backend, PHPUnit, Pest, atau `php artisan test`. Tidak perlu menghapus dependency/file test bawaan Laravel hanya untuk menerapkan keputusan ini.

Hitungan diperiksa dengan membandingkan rincian di layar/PDF terhadap contoh manual. Izin diuji dengan sesi terpisah per role, URL langsung dan action aplikasi. Otomatisasi, jika dipakai, tetap menjalankan alur pengguna melalui browser; tidak menambah suite pengujian backend.

Gunakan database testing terpisah dan data fiktif. Pastikan DB target sebelum menjalankan tes yang mengubah data. Uji locking final memakai MySQL target; hasil SQLite tidak membuktikan row lock MySQL benar.

## 2. Skenario inti

| ID | Acuan | Skenario | Hasil yang diharapkan |
| --- | --- | --- | --- |
| T-01 | FR-01 | Login tiga role, password salah, akun nonaktif | Akses sesuai role; kredensial salah/nonaktif ditolak |
| T-02 | FR-02/BR-16 | Akun Karyawan tanpa employee atau employee sudah terpakai | Validasi menolak |
| T-03 | FR-03/BR-07 | Nominal negatif/pecahan pada standar gaji | Ditolak; Rupiah bulat nol diperbolehkan |
| T-04 | FR-05/BR-01/02 | Rekap dengan pasangan employee/bulan duplikat | Ditolak dengan pesan jelas |
| T-05 | BR-03 | Jumlah hadir/izin/sakit/alpa berbeda hari kerja | Ditolak |
| T-06 | FR-07/BR-06 | Satu rekap belum ada saat generate | Seluruh proses batal, tidak meninggalkan header/detail |
| T-07 | BR-04/05 | Karyawan aktif penuh, nonaktif, dan masuk tengah bulan | Roster sesuai aturan; kasus parsial terlihat sebagai belum didukung |
| T-08 | FR-07/BR-02 | Generate ulang bulan yang sama | Tidak membuat batch kedua |
| T-09 | FR-08/BR-07/08 | Bonus/potongan normal, alasan kosong, net negatif | Normal dihitung; alasan kosong/net negatif ditolak |
| T-10 | BR-09/10 | Ubah standar/absensi setelah generate | Snapshot draft tetap; approve menolak sampai hitung ulang |
| T-11 | FR-09/BR-11 | Approve lalu edit detail/absensi lewat request langsung | Ditolak server-side |
| T-12 | FR-10/BR-12 | Kembalikan approved ke draft dengan/tanpa alasan | Alasan wajib; metadata approved bersih dan log tersimpan |
| T-13 | FR-11/BR-13/14 | Mark paid tanggal valid dan tanggal masa depan | Valid tersimpan; masa depan ditolak |
| T-14 | BR-13 | Coba reopen/edit/delete paid | Seluruh mutasi ditolak |
| T-15 | FR-12/BR-17 | Karyawan membuka detail/PDF karyawan lain | Ditolak tanpa kebocoran data |
| T-16 | BR-17 | Karyawan membuka draft/approved milik sendiri | Tidak terlihat/tidak dapat diunduh |
| T-17 | FR-13/BR-15 | Master berubah setelah paid; cetak slip lama | Snapshot dan nominal slip lama tetap |
| T-18 | BR-19 | Soft delete draft kemudian generate bulan sama | Pulihkan record lama, tidak menabrak unique/duplikasi |
| T-19 | FR-14/BR-21 | Ubah/delete/restore domain | Actor/waktu/log benar; audit tidak berasal dari input |
| T-20 | FR-13 | Filter laporan draft/approved/paid | Total mengikuti filter dan label status benar |
| T-21 | FR-02 | Nonaktifkan atau ubah role Admin aktif terakhir | Ditolak |
| T-22 | Permissions | Admin mencoba payroll; Finance mencoba assign role | Ditolak pada halaman, action, route langsung |

## 3. Hitungan acuan

Input: pokok 3.000.000; tunjangan 300.000; bonus 100.000; alpa 2; tarif 50.000; potongan tambahan 50.000. Hasil: kotor 3.400.000; potongan alpa 100.000; total potongan 150.000; bersih **3.250.000**.

Tambahkan kasus nol alpa, nol bonus, nol seluruh komponen, dan potongan sama dengan kotor sehingga net nol. Total header harus sama dengan penjumlahan detail, termasuk setelah edit bonus dan hitung ulang. Uji batas nominal sesuai kapasitas representasi kalkulator yang dipilih, bukan hanya kapasitas kolom DB.

## 4. Transaksi dan konkurensi

- Dua generate bulan sama secara bersamaan menghasilkan satu batch saja.
- Dua edit detail berbeda pada batch sama tidak kehilangan pembaruan total.
- Save absensi bersamaan dengan approve: perubahan masuk sebelum approval sehingga harus diperiksa, atau ditolak setelah periode terkunci; tidak boleh ada sumber berubah diam-diam di belakang snapshot disahkan.
- Perubahan jabatan/roster bersamaan dengan approve harus terdeteksi sesuai locking dan revalidasi sumber. Uji penambahan karyawan baru, perubahan masa kerja dan nonaktif, bukan hanya nominal jabatan.
- Gagal simpan detail di tengah generate membatalkan header, detail, total dan log bisnis yang belum commit.
- Dua mark-paid tidak menggandakan kejadian pembayaran atau mengubah metadata final.

Gunakan dua sesi browser terpisah yang mengirim aksi hampir bersamaan. Percobaan berurutan tidak membuktikan perlindungan race condition. Jika timing tidak dapat dibuat bertepatan, catat batas pengujian; jangan mengklaim lock sudah terbukti dari klik biasa.

Rollback internal dan constraint database tidak seluruhnya dapat dibuktikan dari layar. Periksa gejala melalui daftar/detail setelah kegagalan yang wajar terjadi di UI, lalu catat aspek yang belum terverifikasi. Jangan membuat endpoint pemicu error, mengubah source production, atau menambah tes backend hanya untuk memaksa skenario.

## 5. Visual dan PDF

Periksa Create/Edit/View tiap Resource pada desktop dan mobile, login bawaan, sidebar hijau tua, validasi field/modal dan error service. Render PDF dengan nama panjang, potongan tambahan berketerangan panjang, serta nominal besar; pastikan tidak terpotong, total terbaca dan status draft/final jelas.

Catat hasil nyata dalam tabel: tanggal, skenario, input, hasil diharapkan, hasil aktual, status dan bukti seperlunya. Jangan menyalin label “lulus” dari rencana ini. Bukti skripsi tidak boleh menampilkan kredensial atau data pribadi nyata.
