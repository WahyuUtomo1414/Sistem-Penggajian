# Tema Sidebar & Branding Filament

Status: terimplementasi (`resources/css/filament/dashboard/theme.css` melalui `viteTheme()`, `darkMode(false)`, palet burgundi, logo & favicon BMC pada `DashboardPanelProvider`).

## 1. Palet & Branding PT Bintang Mandiri Cendrawasih

Tema memakai warna burgundi dan sengaja tidak mengikuti merah terang pada logo **PT Bintang Mandiri Cendrawasih (BMC)**:

| Elemen | Nilai |
| --- | --- |
| Latar sidebar dan area nama perusahaan | Burgundi `#6b1029`, menyatu dari topbar sampai bawah |
| Teks/ikon menu | `#ffffff` |
| Label grup | Putih 85% |
| Hover item menu | Latar putih 12% |
| Item menu aktif | Latar putih 20%, garis kiri putih 3 px, teks tebal |
| Primary Filament | Palet burgundi, warna utama `#8f1d3f` (Light mode only, `darkMode(false)`) |
| Halaman Login | Logo BMC saja |
| Setelah login | Tulisan `PT Bintang Mandiri Cendrawasih` saja, warna putih |
| Favicon | Logo BMC saja (`public/images/bmc-favicon.png`) |
| Radius tombol menu | `0.75rem` |

## 2. Batas kustomisasi

- Gunakan login standar melalui konfigurasi login bawaan panel. Tidak membuat custom Login class, custom auth view, split layout, hero image, atau CSS untuk login.
- Tombol, field, tabel dan modal tetap mengikuti gaya bawaan Filament. Penyesuaian topbar terbatas pada latar burgundi selebar sidebar di layar desktop.
- Nama aplikasi dibaca dari konfigurasi; logo dan favicon memakai milik BMC.
- Sidebar harus tetap mendukung open/close, collapse group, drawer mobile dan navigasi keyboard bawaan.
- Tidak menyembunyikan header sidebar desktop lewat CSS karena posisi branding topbar Sanitra tidak ikut diambil.
- Panel hanya memakai mode terang melalui `darkMode(false)`. Jangan mengubah `html` atau seluruh `.fi-body` demi sidebar.

## 3. Tempat implementasi

Gunakan custom theme resmi panel yang dihasilkan untuk versi Filament terpasang, lalu simpan aturan sidebar di `resources/css/filament/dashboard/theme.css`. Pertahankan import/source scanner theme hasil generator; tambahkan CSS proyek di bawahnya. Theme didaftarkan lewat `viteTheme()` pada `DashboardPanelProvider`.

Warna diatur lewat variabel `--bmc-sidebar`, `--bmc-sidebar-hover`, dan `--bmc-sidebar-active` di bagian atas `theme.css`. Konsepnya mengikuti sidebar panel HIMSI dengan warna diganti burgundi. Setelah mengubah tema, jalankan `npm run build` dan commit isi `public/build`. Header/drawer dan tombol collapse harus diperiksa kontrasnya secara terpisah; jangan menarget semua svg atau seluruh halaman. Pertahankan focus ring bawaan dan bedakan menu aktif selain dari warna saja.

## 4. Pemeriksaan visual

- Login masih layout dan komponen bawaan tanpa sidebar styling bocor.
- Desktop: item aktif jelas, teks terbaca, label grup tidak menabrak ikon.
- Mobile: drawer bisa dibuka/ditutup, scroll dan logout terjangkau, header tidak hilang.
- Menu setiap role sesuai permissions; label panjang seperti “Laporan Penggajian” tidak terpotong secara mengganggu.
- Tidak ada perubahan warna tombol/modal akibat selector sidebar yang terlalu luas.
