# Task 12 — Tema Sidebar

Status: [x] Selesai (build Vite & verifikasi visual tema awal lulus pada Task 13; tema putih-merah diperiksa 24 Desember 2026). Dependensi: 11.

> Catatan: palet hijau pada task ini adalah rancangan awal. Sejak commit `adc4519`, tema aktual adalah sidebar putih dengan aksen merah BMC. Acuan yang berlaku ada di [filament-custom.md](../filament-custom.md).

## Tujuan dan acuan

Menerapkan sidebar forest green dari contoh CSS Sanitra tanpa mengubah login bawaan. Ikuti [filament-custom.md](../filament-custom.md) sebagai sumber palet dan batas scope.

## File yang dibuat/diubah

| Path | Isi |
| --- | --- |
| `resources/css/filament/dashboard/theme.css` | Theme hasil generator dan CSS sidebar scoped |
| `app/Providers/Filament/DashboardPanelProvider.php` | Registrasi theme dan urutan grup menu |
| `vite.config.js` | Entry build theme jika dibutuhkan |
| `package.json`, lockfile frontend | Hanya bila generator/build membutuhkan perubahan |
| `docs/filament-custom.md` | Catat selector/metode aktual yang sudah diverifikasi |

## Langkah kerja

1. Gunakan generator theme resmi versi terpasang; pertahankan import dan scanner sumbernya.
2. Sidebar latar #052e16, teks putih, label sage, hover putih transparan, penanda aktif amber.
3. CSS dibatasi ke sidebar; jangan menyalin override topbar, tombol, seluruh svg atau html/body dari Sanitra.
4. Pertahankan login standar, header sidebar, drawer mobile dan focus ring.
5. Kunci urutan navigation group sesuai resource doc dan sembunyikan grup kosong sesuai izin.
6. Build asset dan periksa hasil di browser, bukan hanya membaca CSS.

## Kriteria selesai

- [ ] Sidebar desktop/mobile sesuai palet dan item aktif jelas.
- [ ] Collapse/drawer, scroll, keyboard focus dan logout tetap berfungsi.
- [ ] Login, topbar, tombol dan modal tetap gaya bawaan tanpa CSS bocor.
- [ ] Tidak ada logo/branding Sanitra terbawa.
- [ ] Nama menu panjang terbaca, dan menu tiap role tetap benar.

Di luar task: custom login, redesign global, dark mode tambahan dan logo baru.
