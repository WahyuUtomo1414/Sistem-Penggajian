# Catatan Bug dan Pengujian Ulang

Tanggal: 2 Desember 2026, diperbarui 24 Desember 2026. Scope: temuan review, retest commit `6b15998`, dan uji menyeluruh pada `354452a`.

## Ringkasan

| ID | Temuan | Perbaikan | Status verifikasi |
| --- | --- | --- | --- |
| BUG-01 | Parser uang membaca `1.000` sebagai 1 tetapi `1.500` sebagai 1500 | Input pengguna hanya digit; parser nilai decimal internal dipisahkan; field nominal diberi validasi integer dan contoh input | **Lulus uji browser** (`1.000`, `1.500`, `1,500`, `-50000`, `1000.5`, `1e5` ditolak; `1500000` & `0` tersimpan `Rp1.500.000` / `Rp0`) |
| BUG-02 | Seeder create/restore absensi langsung tanpa lock payroll | Lock periode dalam transaksi; lewati approved/paid dan semua existing rekap; create baru melalui SaveAttendanceService; master terhapus tidak otomatis dipulihkan | **Lulus**: uji lock browser (T-11) dan rerun seeder 3 kali pada database uji, isi tabel tidak berubah |
| BUG-03 | Hapus/pulihkan master tidak mencatat activity log | MasterLifecycleService memeriksa policy, mengunci record, mengubah data dan mencatat event dalam satu transaksi; action jabatan/karyawan memakai service ini | **Lulus uji browser** (`JOB0004` hapus & pulihkan tercatat di `Riwayat Aktivitas` dengan actor `Alya Pratama`; `JOB0001` terpakai tidak dapat dihapus) |
| BUG-04 | Indeks menyatakan seluruh task terverifikasi meski cakupan browser belum lengkap | Status dokumen dibedakan antara implementasi, hasil uji terdahulu dan pengujian ulang saat ini | **Lulus** — hasil aktual commit `6b15998` dicatat rinci di `docs/testing-results.md` |
| BUG-05 | Logo pada halaman login mengecil setelah kata sandi salah | Ukuran logo ditentukan dari status login, bukan nama route | **Lulus**: tinggi logo tetap 64 px |
| BUG-06 | PDF laporan dengan periode tidak valid menghasilkan error 500 | Periode tidak valid dibalas 404; halaman laporan kembali ke bulan berjalan | **Lulus** |
| BUG-07 | Generate dan Hitung Ulang berhenti tanpa pesan bila potongan melebihi gaji kotor | Pesan menyebut kode dan nama karyawan yang bermasalah | **Lulus** |
| BUG-08 | Notifikasi berhasil setelah mengubah komponen slip tidak tampil dan total tidak langsung berubah | Halaman batch dimuat ulang melalui event setelah simpan | **Lulus** |
| BUG-09 | Tandai Dibayar dengan tanggal sebelum pengesahan ditolak tanpa pesan | Validasi tanggal minimum dengan pesan jelas | **Lulus** |
| BUG-10 | Sebagian pesan validasi masih berbahasa Inggris | Terjemahan dilengkapi di `lang/id/validation.php` | **Lulus** |
| BUG-11 | Dua rekap absensi serentak pada bulan baru kadang gagal dengan pesan kesalahan sistem karena deadlock MySQL | Transaksi semua service tulis diulang sampai 3 kali bila terjadi deadlock | **Lulus**: 7 ronde berhasil, 1 deadlock tertangani |
| BUG-12 | Slip terbaru Karyawan diurutkan menurut waktu pembuatan, sehingga Oktober tampil di atas November | Diurutkan menurut periode di dasbor dan Slip Gaji Saya | **Lulus** |
| BUG-13 | Dasbor Admin menagih rekap absensi karyawan yang belum masuk atau sudah keluar | Hanya menghitung karyawan yang bekerja pada bulan tersebut | **Lulus**: 12/15 menjadi 12/12 pada data uji |
| BUG-14 | Judul kolom PDF slip tidak sejajar dengan nominal | Perataan judul kolom diperbaiki | **Lulus** |
| BUG-15 | Pesan validasi diawali huruf kecil, misalnya `karyawan Terkait` | Nama kolom diawali huruf kapital | **Lulus** |

Seeder juga mengembalikan actor autentikasi semula melalui finally agar pemanggil tidak mewarisi actor Finance dari proses seeding payroll.

## Langkah reproduksi dan retest

### BUG-01 — Nominal uang

1. Login Admin dan buka tambah/ubah jabatan.
2. Masukkan `1.000`, `1.500`, `1,500`, angka negatif, pecahan, atau notasi eksponen pada nominal. Pengguna harus mendapat validasi, bukan nilai berbeda yang disimpan diam-diam.
3. Masukkan `1500000` dan nol; simpan, buka ulang, pastikan nilai Rp1.500.000 dan Rp0 tetap benar.
4. Ulangi pada bonus/potongan di draft payroll sebagai Finance.
5. Hitung ulang dan sahkan batch untuk memastikan nilai database seperti `1500000.000000` tetap diterima kalkulator internal.

### BUG-02 — Seeder dan periode terkunci

1. Skenario browser: sahkan batch, coba create/edit/delete/restore rekap periode tersebut melalui UI dan URL langsung; perubahan harus ditolak.
2. Seeder tidak mempunyai UI dan tidak dibuatkan endpoint khusus untuk pengujian. Verifikasi idempotensi seeder merupakan pemeriksaan operasional tersendiri pada lingkungan demo, bukan pengganti uji browser atau unit test.
3. Jika seeder dijalankan kembali pada lingkungan demo, rekap approved/paid dan record yang sengaja dihapus tidak boleh berubah. Hal ini terbukti pada uji 24 Desember 2026.

### BUG-03 — Log master

1. Admin membuat jabatan dan karyawan fiktif yang belum direferensikan transaksi/akun.
2. Hapus, lihat recycle bin, pulihkan, kemudian buka Riwayat Aktivitas.
3. Pastikan ada masing-masing event hapus/pulihkan dengan actor dan kode record yang benar. Data transaksi tidak boleh dihapus untuk menyiapkan skenario ini.
4. Coba menghapus master yang sudah direferensikan; aksi harus ditolak. Finance/Karyawan tidak boleh menjalankan aksi tersebut.

## Kendala lingkungan sebelum retest `6b15998` (histori)

Kendala berikut terjadi pada sesi perbaikan `45c5b8b`. Browser kemudian dapat dipakai dan retest pada `6b15998` sudah dijalankan.

- Server lokal `127.0.0.1:8099` belum berjalan saat diperiksa. Menjalankan `php84 artisan serve` melalui sandbox ditolak: `Failed to listen ... Operation not permitted`.
- Wrapper Playwright CLI tidak dapat mengambil paket dari registry: `ENOTFOUND registry.npmjs.org`.
- Alternatif Playwright lokal sudah tersedia, tetapi Chromium gagal launch sebelum halaman dapat dibuka (`Target page, context or browser has been closed`). Tidak ada hasil browser yang disimpulkan dari percobaan launch ini.
- Inventaris browser bawaan tidak tersedia: `The browser access host is unavailable`.

## Pemeriksaan kode pada sesi perbaikan `45c5b8b`

- Tinjauan jalur input pengguna dan nilai decimal internal pada kalkulator.
- Tinjauan lock periode dan jalur seeder, serta service/action lifecycle master.
- Pemeriksaan sintaks PHP pada 102 file app dan seeder: valid.
- Formatter Pint pada file PHP yang berubah: dijalankan, tanpa unit/feature test backend.
- Hasil browser terdahulu di [testing-results.md](testing-results.md) bagian 1–4 dipertahankan sebagai histori; retest setelah perbaikan dicatat pada bagian 5.

## Yang masih terbuka

Tidak ada bug terbuka dari skenario yang sudah dijalankan. Batas pengujian yang tersisa ada di [testing-results.md](testing-results.md) bagian 6.4.

Hasil berikutnya dicatat per skenario. Bug tidak ditutup hanya berdasarkan lint atau review kode.
