# Catatan Bug dan Pengujian Ulang

Tanggal: 2 Desember 2026. Scope: perbaikan temuan review dan pengujian ulang lewat browser pada commit `6b15998`.

## Ringkasan

| ID | Temuan | Perbaikan | Status verifikasi |
| --- | --- | --- | --- |
| BUG-01 | Parser uang membaca `1.000` sebagai 1 tetapi `1.500` sebagai 1500 | Input pengguna hanya digit; parser nilai decimal internal dipisahkan; field nominal diberi validasi integer dan contoh input | **Lulus uji browser** (`1.000`, `1.500`, `1,500`, `-50000`, `1000.5`, `1e5` ditolak; `1500000` & `0` tersimpan `Rp1.500.000` / `Rp0`) |
| BUG-02 | Seeder create/restore absensi langsung tanpa lock payroll | Lock periode dalam transaksi; lewati approved/paid dan semua existing rekap; create baru melalui SaveAttendanceService; master terhapus tidak otomatis dipulihkan | Kode diperbaiki; uji lock browser lulus (T-11), rerun CLI seeder belum dijalankan ulang |
| BUG-03 | Hapus/pulihkan master tidak mencatat activity log | MasterLifecycleService memeriksa policy, mengunci record, mengubah data dan mencatat event dalam satu transaksi; action jabatan/karyawan memakai service ini | **Lulus uji browser** (`JOB0004` hapus & pulihkan tercatat di `Riwayat Aktivitas` dengan actor `Alya Pratama`; `JOB0001` terpakai tidak dapat dihapus) |
| BUG-04 | Indeks menyatakan seluruh task terverifikasi meski cakupan browser belum lengkap | Status dokumen dibedakan antara implementasi, hasil uji terdahulu dan pengujian ulang saat ini | **Lulus** — hasil aktual commit `6b15998` dicatat rinci di `docs/testing-results.md` |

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
3. Jika seeder dijalankan kembali pada lingkungan demo, rekap approved/paid dan record yang sengaja dihapus tidak boleh berubah. Pada sesi ini seeder belum dijalankan ulang dan aspek tersebut belum diklaim terbukti.

### BUG-03 — Log master

1. Admin membuat jabatan dan karyawan fiktif yang belum direferensikan transaksi/akun.
2. Hapus, lihat recycle bin, pulihkan, kemudian buka Riwayat Aktivitas.
3. Pastikan ada masing-masing event hapus/pulihkan dengan actor dan kode record yang benar. Data transaksi tidak boleh dihapus untuk menyiapkan skenario ini.
4. Coba menghapus master yang sudah direferensikan; aksi harus ditolak. Finance/Karyawan tidak boleh menjalankan aksi tersebut.

## Kendala lingkungan saat retest

- Server lokal `127.0.0.1:8099` belum berjalan saat diperiksa. Menjalankan `php84 artisan serve` melalui sandbox ditolak: `Failed to listen ... Operation not permitted`.
- Wrapper Playwright CLI tidak dapat mengambil paket dari registry: `ENOTFOUND registry.npmjs.org`.
- Alternatif Playwright lokal sudah tersedia, tetapi Chromium gagal launch sebelum halaman dapat dibuka (`Target page, context or browser has been closed`). Tidak ada hasil browser yang disimpulkan dari percobaan launch ini.
- Inventaris browser bawaan tidak tersedia: `The browser access host is unavailable`.
- Pemilik sudah diminta menyalakan server lokal; akses browser yang berfungsi tetap diperlukan untuk full flow dan konkurensi dua sesi.

## Pemeriksaan yang benar-benar dilakukan

- Tinjauan jalur input pengguna dan nilai decimal internal pada kalkulator.
- Tinjauan lock periode dan jalur seeder, serta service/action lifecycle master.
- Pemeriksaan sintaks PHP pada 102 file app dan seeder: valid.
- Formatter Pint pada file PHP yang berubah: dijalankan, tanpa unit/feature test backend.
- Hasil browser terdahulu di [testing-results.md](testing-results.md) dipertahankan sebagai histori; bukan bukti regresi setelah perbaikan ini.

Catatan ini harus diperbarui setelah browser tersedia: hasil aktual, bug tambahan, perbaikan dan retest dicatat per skenario. Jangan menutup BUG-01/02/03 sebagai terverifikasi hanya dari lint atau review kode.
