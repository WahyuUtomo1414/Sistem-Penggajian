# Task 06 — Kalkulator Gaji

Status: [~] Terimplementasi (verifikasi hasil hitungan lewat UI payroll & PDF pada Task 07–10). Dependensi: 02.

## Tujuan dan acuan

Menyediakan satu sumber formula tanpa query DB atau dependensi Filament. Ikuti [database.md §7](../database.md), [architecture.md §7](../architecture.md), dan [testing.md §3](../testing.md).

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `app/Support/PayrollCalculator.php` | Kalkulasi murni komponen/hasil |
| `app/Support/MoneyFormatter.php` | Format Indonesia untuk UI/PDF, terpisah dari perhitungan |
| `docs/architecture.md` | Catat strategi aritmetika dan batas input final |

## Langkah kerja

1. Tentukan representasi tanpa float: aritmetika decimal atau integer Rupiah dengan batas aman; cek dukungan runtime sebelum memilih.
2. Definisikan input kanonis: gaji pokok, tunjangan, bonus, hari alpa, tarif potongan, potongan tambahan.
3. Terapkan rumus: potongan alpa = hari × tarif; kotor = pokok + tunjangan + bonus; potongan = alpa + tambahan; bersih = kotor − potongan.
4. Validasi bilangan Rupiah bulat dan komponen nonnegatif; tolak net negatif, jangan clamp ke nol.
5. Return hasil kanonis yang dapat disimpan pada decimal(20,6), bukan string dengan titik ribuan.
6. Format Rp dan separator Indonesia hanya pada formatter presentasi; formula tidak diduplikasi di Blade/Resource.

## Kriteria selesai

Kalkulator tidak diuji dengan unit test. Setelah UI payroll pada task 07–08 tersedia, masukkan variasi komponen melalui browser, lalu bandingkan hasil layar/PDF dengan hitungan manual. Sebelum itu hanya tinjau kontrak/rumus kode; kriteria hasil hitungan tetap pending.

- [ ] Contoh acuan menghasilkan kotor 3.400.000, potongan 150.000, bersih 3.250.000.
- [ ] Net nol valid; net negatif dan nominal pecahan ditolak.
- [ ] Kasus nol alpa/bonus/tunjangan dan batas nominal diuji melalui form payroll setelah tersedia.
- [ ] Tidak ada query database, mutasi model, atau cast float pada kalkulator.
- [ ] Batas input yang menjamin tidak overflow terdokumentasi dan dipakai kembali di form/service.

Di luar task: menyimpan snapshot atau menjumlahkan header payroll di database.
