# Tema Sidebar & Branding Filament

Status: terimplementasi (`resources/css/filament/dashboard/theme.css` melalui `viteTheme()`, `darkMode(false)`, `Color::Red`, logo & favicon BMC pada `DashboardPanelProvider`).

## 1. Palet & Branding PT Bintang Mandiri Cendrawasih

Tema diselaraskan dengan logo merah **PT Bintang Mandiri Cendrawasih (BMC)** agar tidak bertabrakan dengan warna merah logo:

| Elemen | Nilai |
| --- | --- |
| Latar sidebar/header/nav/footer | `#ffffff` (Putih bersih, border kanan `#e5e7eb`) |
| Teks/ikon menu default | Teks `#374151`, ikon `#6b7280` |
| Label grup | `#9ca3af` |
| Hover item menu | Latar `#fef2f2`, teks & ikon `#dc2626` |
| Item menu aktif | Latar merah BMC `#dc2626`, teks & ikon `#ffffff` |
| Primary Filament | `Color::Red` (Light mode only, `darkMode(false)`) |
| Halaman Login | Logo BMC + nama `PT Bintang Mandiri Cendrawasih` di bawahnya |
| Dashboard (Header Logo) | Logo BMC + nama `PT Bintang Mandiri Cendrawasih` di bawahnya |
| Favicon | Logo BMC saja (`public/images/bmc-favicon.png`) |
| Radius tombol menu | `0.625rem` |

## 2. Batas kustomisasi

- Gunakan login standar melalui konfigurasi login bawaan panel. Tidak membuat custom Login class, custom auth view, split layout, hero image, atau CSS untuk login.
- Tombol, field, tabel dan modal tetap mengikuti gaya bawaan Filament. Penyesuaian topbar terbatas pada tinggi minimum `4.5rem` dan logo yang diratakan di tengah kolom sidebar pada layar desktop.
- Nama aplikasi dibaca dari konfigurasi; logo dan favicon memakai milik BMC.
- Sidebar harus tetap mendukung open/close, collapse group, drawer mobile dan navigasi keyboard bawaan.
- Tidak menyembunyikan header sidebar desktop lewat CSS karena posisi branding topbar Sanitra tidak ikut diambil.
- Panel hanya memakai mode terang melalui `darkMode(false)`. Jangan mengubah `html` atau seluruh `.fi-body` demi sidebar.

## 3. Tempat implementasi

Gunakan custom theme resmi panel yang dihasilkan untuk versi Filament terpasang, lalu simpan aturan sidebar di `resources/css/filament/dashboard/theme.css`. Pertahankan import/source scanner theme hasil generator; tambahkan CSS proyek di bawahnya. Theme didaftarkan lewat `viteTheme()` pada `DashboardPanelProvider`.

Aturan utama pada kode saat ini:

```css
.fi-sidebar,
.fi-sidebar .fi-sidebar-header,
.fi-sidebar .fi-sidebar-nav,
.fi-sidebar .fi-sidebar-footer {
    background-color: #ffffff;
}

.fi-sidebar {
    border-right: 1px solid #e5e7eb;
}

.fi-sidebar .fi-sidebar-item-label {
    color: #374151;
    font-weight: 500;
}

.fi-sidebar .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover {
    background-color: #fef2f2;
}

.fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
.fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover {
    background-color: #dc2626;
    box-shadow: 0 1px 2px rgba(220, 38, 38, 0.25);
}

.fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
.fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon {
    color: #ffffff;
    font-weight: 600;
}
```

Cuplikan ini hanya memuat aturan utama; isi lengkapnya ada di `theme.css`. Tampilan putih-merah ini sudah diperiksa pada 24 Desember 2026 di desktop dan ukuran ponsel. Header/drawer dan tombol collapse harus diperiksa kontrasnya secara terpisah; jangan menarget semua svg atau seluruh halaman. Pertahankan focus ring bawaan dan bedakan menu aktif selain dari warna saja.

## 4. Pemeriksaan visual

- Login masih layout dan komponen bawaan tanpa sidebar styling bocor.
- Desktop: item aktif jelas, teks terbaca, label grup tidak menabrak ikon.
- Mobile: drawer bisa dibuka/ditutup, scroll dan logout terjangkau, header tidak hilang.
- Menu setiap role sesuai permissions; label panjang seperti “Laporan Penggajian” tidak terpotong secara mengganggu.
- Tidak ada perubahan warna tombol/modal akibat selector sidebar yang terlalu luas.
