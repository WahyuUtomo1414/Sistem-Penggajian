# Daftar Pengujian Sistem Penggajian

Tanggal penyusunan: 2 Desember 2026.
Diperbarui 24 Desember 2026 berdasarkan uji menyeluruh pada commit **354452a** ditambah perbaikan BUG-05 sampai BUG-15.
Metode: **browser saja**, tanpa unit test atau feature test backend.

## 1. Status saat ini

Dokumen ini merangkum apa yang sudah diuji dan apa yang masih perlu diuji. Hasil rinci ada di [testing-results.md](testing-results.md).

| Status | ID / area |
| --- | --- |
| Lulus pada uji 24 Desember 2026 | T-01 sampai T-22, dua sesi serentak, rerun seeder, tampilan desktop dan ponsel, PDF ekstrem |
| Lulus setelah perbaikan | T-20, dasbor, rekap absensi serentak (lihat [bug-log.md](bug-log.md)) |
| Belum diuji | Penambahan karyawan baru serentak dengan pengesahan, rollback akibat kegagalan server, browser lain, hosting |

Lulus berarti variasi yang tercatat sudah dicoba, bukan seluruh variasi pada ID tersebut. Variasi lengkapnya ada di testing-results.md bagian 6.

Sumber histori: [testing-results.md](testing-results.md). Detail temuan/perbaikan: [bug-log.md](bug-log.md). Rancangan aturan pengujian: [testing.md](testing.md).

## 2. Persiapan

1. Jalankan aplikasi lokal dan pastikan browser dapat mengaksesnya. Server pengujian terdahulu menggunakan `http://127.0.0.1:8099`.
2. Gunakan database demo terpisah dan data fiktif; jangan menjalankan skenario mutasi pada data operasional.
3. Sediakan sesi browser terpisah untuk Admin, Finance dan Karyawan. Akun contoh: Alya, Bima dan Citra pada dataset demo; password tidak dicatat pada dokumen ini.
4. Dataset utama: 10 karyawan, 20 rekap absensi, November 2026 paid dan Desember 2026 draft. Periksa kondisi aktual sebelum mengubah data.
5. Gunakan fixture/periode demo tambahan untuk pengujian penuh sampai paid karena status paid tidak dapat dibuka kembali melalui aplikasi. Pertahankan dataset acuan bila masih dibutuhkan untuk demonstrasi.
6. Catat commit, tanggal, URL, lingkungan, input, hasil aktual, bukti dan status per skenario. Tangkapan layar tidak boleh menampilkan password atau data nyata.

## 3. Matriks pengujian utama

Kolom terakhir merangkum sesi pertama, sebelum perbaikan `45c5b8b`. Hasil terbaru setiap ID ada di [testing-results.md](testing-results.md) bagian 6.

| ID | Actor | Yang perlu dicoba di browser | Hasil yang diharapkan | Histori sesi pertama |
| --- | --- | --- | --- | --- |
| T-01 | Semua | Buka dashboard tanpa login; login tiga role; password salah; akun nonaktif | Anonim menuju login, kredensial salah/nonaktif ditolak, role masuk ke menu yang sesuai | Login tiga role dan redirect anonim lulus; variasi gagal belum dicatat |
| T-02 | Admin | Buat akun Karyawan tanpa employee; pilih employee yang sudah mempunyai akun | Penyimpanan ditolak, tidak ada akun/relasi ganda | Belum ada hasil eksplisit |
| T-03 | Admin | Simpan nominal negatif, pecahan, `1.000`, `1.500`, `1,500`, notasi eksponen; lalu `1500000` dan nol | Input ambigu/tidak valid ditolak; angka digit valid tersimpan dan tampil benar saat dibuka kembali | Belum ada hasil eksplisit; parser sudah diperbaiki |
| T-04 | Admin | Tambah rekap untuk karyawan dan bulan yang sudah ada | Duplikasi ditolak dengan pesan yang jelas | Lulus untuk duplikasi rekap |
| T-05 | Admin | Simpan rekap dengan jumlah hadir + izin + sakit + alpa tidak sama dengan hari kerja | Ditolak; rekap valid bisa disimpan | Lulus untuk jumlah hari tidak cocok; jalur valid perlu dicatat kembali |
| T-06 | Finance | Generate bulan yang salah satu rekap karyawannya belum tersedia | Seluruh proses ditolak, daftar/detail tidak menyisakan batch parsial | Belum ada hasil eksplisit |
| T-07 | Admin, Finance | Siapkan karyawan penuh, nonaktif dan masuk tengah bulan; generate periode demo | Hanya yang memenuhi syarat masuk; kasus parsial diberi informasi belum didukung | Belum ada hasil eksplisit |
| T-08 | Finance | Generate kembali bulan yang sudah memiliki batch | Ditolak, tetap satu batch per periode | Belum ada hasil eksplisit |
| T-09 | Finance | Ubah bonus/potongan valid, tanpa alasan, sampai net negatif, nol, dan format nominal ambigu | Hitungan valid tersimpan, total header ikut berubah; input tidak valid ditolak tanpa menutup modal | Lulus untuk alasan kosong dan net negatif; variasi lain perlu dicatat |
| T-10 | Admin, Finance | Setelah generate, ubah nominal jabatan atau absensi; coba sahkan sebelum/sesudah Hitung Ulang | Snapshot draft tidak otomatis berubah; pengesahan menolak sumber usang; hitung ulang memperbarui sumber dan mempertahankan input Finance yang relevan | Belum ada hasil eksplisit |
| T-11 | Admin, Finance | Sahkan batch; coba edit komponen serta create/edit/delete/restore absensi melalui tombol dan URL langsung | Seluruh mutasi sumber/detail yang terkunci ditolak server-side | Lulus untuk indikator absensi paid dan URL edit ditolak; variasi lain perlu dicatat |
| T-12 | Finance | Sahkan, kembalikan ke draft dengan/tanpa alasan | Alasan wajib; metadata pengesahan bersih, absensi terbuka lagi dan log alasan tersedia | Lulus untuk approved → draft dengan alasan; tanpa alasan belum dicatat |
| T-13 | Finance | Tandai batch dibayar dengan tanggal masa depan, sebelum pengesahan, dan tanggal valid | Tanggal tidak valid ditolak; valid menjadi paid dengan actor/waktu/tanggal aktual | Belum ada hasil eksplisit; adanya data seed paid bukan bukti pengujian form |
| T-14 | Finance | Setelah paid, coba hitung ulang, ubah komponen, reopen dan hapus termasuk lewat request browser yang tersedia | Paid tetap final; mutasi ditolak server-side | Tombol mutasi pada paid tercatat tidak tampil; penolakan request mutasi belum dicatat |
| T-15 | Karyawan | Buka detail/slip sendiri, lalu URL PDF milik rekan kerja | Milik sendiri yang paid bisa diakses; milik orang lain ditolak tanpa bocor data | Lulus untuk slip/PDF sendiri dan penolakan PDF rekan |
| T-16 | Karyawan | Buka daftar serta URL slip sendiri yang masih draft dan approved | Belum muncul dan tidak dapat diunduh sampai paid | Lulus untuk penolakan PDF draft sendiri; approved perlu dicatat |
| T-17 | Admin, Finance, Karyawan | Setelah paid, ubah nama/jabatan/standar gaji master lalu buka slip lama | Nama, jabatan, komponen dan nominal slip historis tetap sesuai snapshot | Belum ada hasil eksplisit |
| T-18 | Finance | Hapus draft, coba generate bulan sama, pulihkan draft lama | Tidak ada batch ganda; header dan 10 detail dipulihkan konsisten | Hapus/pulihkan 10 detail lulus; generate saat draft terhapus belum dicatat |
| T-19 | Admin, Finance | Create/edit/delete/restore master dan absensi; periksa audit serta riwayat aktivitas tiap role | Actor/waktu benar; event hapus/pulihkan master tersedia; Admin tidak melihat log payroll | Audit dan scope log tercatat lulus; lifecycle master baru perlu retest |
| T-20 | Finance | Filter periode dan status draft/approved/paid; bandingkan layar dan cetak rekap | Total sesuai detail/filter; paid berlabel pengeluaran aktual, draft/approved belum dibayar | November paid dan Desember draft beserta respons PDF lulus; variasi approved perlu dicatat |
| T-21 | Admin | Nonaktifkan atau ubah role Admin aktif terakhir | Ditolak, akses pengelola terakhir tetap ada | Nonaktifkan Admin terakhir lulus; perubahan role perlu dicatat |
| T-22 | Semua | Buka menu/URL/action lintas role, termasuk akun dan payroll | Admin tidak mengelola payroll; Finance tidak mengelola user/absensi; Karyawan tidak mengakses master/payroll global | Penolakan sejumlah URL langsung tiga role tercatat lulus; mutasi langsung perlu dicatat |

## 4. Full flow yang harus dituntaskan

Gunakan satu periode demonstrasi yang belum final. Jalankan urutan ini melalui UI, bukan mengubah status atau total langsung di database.

| Urutan | Actor | Langkah | Pemeriksaan |
| --- | --- | --- | --- |
| 1 | Anonim | Buka dashboard | Diarahkan ke login bawaan Filament |
| 2 | Admin | Periksa/buat jabatan, karyawan dan akun sesuai kebutuhan fixture | Validasi dan izin benar, nominal tidak berubah tafsir |
| 3 | Admin | Lengkapi rekap seluruh karyawan eligible pada periode demo | Jumlah hari valid, satu rekap per karyawan/bulan |
| 4 | Finance | Generate penggajian periode demo | Satu header draft, satu detail per karyawan; jumlah dan total benar |
| 5 | Finance | Isi bonus/potongan serta alasan | Detail dan total header berubah sesuai hitungan manual |
| 6 | Admin, Finance | Ubah sumber setelah generate lalu coba sahkan | Pengesahan ditolak karena sumber berubah |
| 7 | Finance | Hitung ulang dan periksa detail | Snapshot diperbarui, input bonus/potongan yang masih relevan dipertahankan |
| 8 | Finance, Admin | Sahkan, lalu coba edit rekap/detail | Batch approved dan sumber/detail terkunci |
| 9 | Finance, Admin | Kembalikan ke draft dengan alasan, koreksi rekap dan hitung ulang | Metadata pengesahan bersih, koreksi diperbolehkan dan alasan tercatat |
| 10 | Finance | Sahkan lagi, tandai dibayar dengan tanggal valid | Paid final dengan metadata lengkap |
| 11 | Karyawan | Login, lihat slip periode tersebut, unduh PDF | Hanya slip sendiri paid yang dapat diakses dan hitungannya benar |
| 12 | Finance | Buka laporan dan cetak rekap periode yang sama | Jumlah karyawan/total sesuai detail dan label status benar |
| 13 | Admin, Karyawan | Ubah master setelah paid dan buka kembali slip lama | Snapshot slip final tetap sama |
| 14 | Admin, Finance | Periksa audit/log, sesi silang, logout dan akses anonim | Scope role dan jejak aktivitas benar; logout menutup akses |

Skenario hapus/pulihkan draft dijalankan sebelum finalisasi pada batch demo terpisah atau sebelum langkah 8, agar tidak mencoba menghapus paid.

## 5. Acuan hitungan

| Contoh | Kotor | Potongan | Bersih |
| --- | --- | --- | --- |
| Manual: pokok 3.000.000 + tunjangan 300.000 + bonus 100.000; alpa 2 × 50.000; tambahan 50.000 | Rp3.400.000 | Rp150.000 | Rp3.250.000 |
| Dataset November 2026, 10 karyawan | Rp30.100.000 | Rp350.000 | Rp29.750.000 |
| Dataset Desember 2026, 10 karyawan | Rp30.050.000 | Rp225.000 | Rp29.825.000 |

Nilai dataset di atas berlaku jika input demo tidak berubah. Setelah sengaja mengubah sumber/bonus pada fixture, hasil baru dibandingkan dengan hitungan manual untuk input baru. Jangan menyatakan gagal hanya karena hasil fixture berubah dari angka acuan lama.

## 6. Pengujian tambahan

| Area | Cara memeriksa | Status |
| --- | --- | --- |
| Dua generate periode sama | Dua sesi Finance menekan Generate hampir bersamaan; cek tidak ada batch ganda | Lulus 24 Desember 2026 |
| Dua edit detail | Dua sesi Finance menyimpan detail berbeda pada batch sama; cek kedua perubahan dan jumlah total | Lulus 24 Desember 2026 |
| Save absensi vs pengesahan | Admin dan Finance menyimpan hampir bersamaan; sumber tidak boleh berubah diam-diam setelah disahkan | Lulus 24 Desember 2026 |
| Perubahan roster/master vs pengesahan | Ubah data eligible atau standar gaji saat Finance mengesahkan; cek konsistensi snapshot dan penolakan bila sumber berubah | Lulus 24 Desember 2026 untuk gaji jabatan dan penonaktifan karyawan |
| Dua tandai dibayar | Dua sesi Finance mengirim aksi pada batch approved; cek tidak ada perubahan metadata final/ganda | Lulus 24 Desember 2026 |
| Visual desktop/mobile | Login standar, sidebar putih-merah BMC, dasbor, profil, drawer, form/modal, tabel dan validasi | Lulus 24 Desember 2026 |
| PDF panjang | Nama panjang, catatan panjang dan nominal besar tidak terpotong; draft/final berlabel benar | Lulus 24 Desember 2026 |
| Hapus/pulihkan master | Master fiktif tanpa referensi dihapus/dipulihkan; cek dua event dan actor pada log | Lulus untuk jabatan dan karyawan |

Klik berurutan tidak membuktikan konkurensi. Catat jika pengiriman request tidak bertepatan atau bukti timing tidak cukup; jangan mengklaim lock terbukti hanya karena percobaan biasa berhasil.

## 7. Pemeriksaan yang bukan pengujian browser

| Pemeriksaan | Hasil yang sudah dicatat | Batas |
| --- | --- | --- |
| Sintaks PHP | 102 file app/seeder valid pada sesi perbaikan | Tidak membuktikan hitungan, izin atau transaksi saat aplikasi berjalan |
| Pint | Formatter dijalankan pada file PHP yang berubah | Tidak membuktikan perilaku fitur |
| Tinjauan kode | Parser, lock seeder dan log lifecycle master diperbaiki pada 45c5b8b | Parser dan log master lulus retest pada `6b15998`; rerun seeder lulus 24 Desember 2026 |
| Rerun seeder | Dijalankan 3 kali pada 24 Desember 2026, isi tabel tidak berubah | Pemeriksaan operasional tersendiri pada lingkungan demo; tidak tersedia lewat UI dan bukan pengganti full flow |

Tidak ada unit test, feature test backend atau endpoint pemicu error khusus yang diperlukan untuk menjalankan checklist browser ini.

## 8. Format hasil saat pelaksanaan

Isi satu baris untuk setiap variasi penting, bukan satu label Lulus untuk semua variasi yang belum dicoba.

| ID / variasi | Tanggal / commit | Role / periode fixture | Input dan langkah singkat | Hasil aktual | Bukti | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Hasil yang sudah ada dicatat di [testing-results.md](testing-results.md) | — | — | — | — | — | — |

Status yang digunakan: **Lulus**, **Gagal**, **Terhalang**, atau **Belum diuji**. Bug yang ditemukan dicatat pada bug-log, diperbaiki, kemudian skenario yang gagal dan alur terkait diuji ulang. Full flow tidak ditutup sebelum cakupan yang disepakati memiliki hasil aktual dan keterbatasannya dicatat.
