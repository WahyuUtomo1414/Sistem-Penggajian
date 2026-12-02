# Tema Sidebar & Branding Filament

Status: terimplementasi (`resources/css/filament/dashboard/theme.css` melalui `viteTheme()`, `darkMode(false)`, `Color::Red`, logo & favicon BMC pada `DashboardPanelProvider`).

## 1. Palet & Branding PT Bintang Mandiri Cendrawasih

Tema diselaraskan dengan logo merah **PT Bintang Mandiri Cendrawasih (BMC)** agar tidak bertabrakan dengan warna merah logo:

| Elemen | Nilai |
| --- | --- |
| Latar sidebar/header/nav/footer | `#18181b` (Charcoal Gelap) |
| Teks/ikon menu | `#ffffff` |
| Label grup | `rgba(212, 212, 216, 0.72)` |
| Hover dan item aktif | `rgba(255, 255, 255, 0.10)` |
| Penanda item aktif | Strip kiri merah BMC `#ef4444`, 3px |
| Primary Filament | `Color::Red` |
| Halaman Login | Logo BMC + nama `PT Bintang Mandiri Cendrawasih` |
| Dashboard (Sidebar Header) | Logo BMC saja (dalam kontainer putih membulat) |
| Favicon | Logo BMC saja (`public/images/bmc-favicon.png`) |
| Radius tombol menu | `0.75rem` |

## 2. Batas kustomisasi

- Gunakan login standar melalui konfigurasi login bawaan panel. Tidak membuat custom Login class, custom auth view, split layout, hero image, atau CSS untuk login.
- Topbar, tombol, field, tabel dan modal tetap mengikuti gaya bawaan Filament. Tidak menyalin override topbar/brand block atau tinggi topbar 5rem Sanitra.
- Pakai nama aplikasi sendiri dari konfigurasi; tidak membawa logo, favicon, atau nama Sanitra.
- Sidebar harus tetap mendukung open/close, collapse group, drawer mobile dan navigasi keyboard bawaan.
- Tidak menyembunyikan header sidebar desktop lewat CSS karena posisi branding topbar Sanitra tidak ikut diambil.
- Mode terang cukup untuk versi pertama; jika dark mode dinonaktifkan, dokumentasikan sebagai konfigurasi panel. Jangan mengubah `html` atau seluruh `.fi-body` demi sidebar.

## 3. Tempat implementasi

Gunakan custom theme resmi panel yang dihasilkan untuk versi Filament terpasang, lalu simpan aturan sidebar di `resources/css/filament/dashboard/theme.css`. Pertahankan import/source scanner theme hasil generator; tambahkan CSS proyek di bawahnya. Registrasi build theme mengikuti API versi yang dipasang dan dicatat saat implementasi.

Cuplikan adaptasi selector dari Sanitra; verifikasi DOM Filament target sebelum digunakan:

```css
.fi-sidebar {
    --payroll-sidebar-bg: #052e16;
    --payroll-sidebar-accent: #f59e0b;
    background: var(--payroll-sidebar-bg);
}

.fi-sidebar .fi-sidebar-nav,
.fi-sidebar .fi-sidebar-footer {
    background: var(--payroll-sidebar-bg);
}

.fi-sidebar .fi-sidebar-item-label,
.fi-sidebar .fi-sidebar-item-icon,
.fi-sidebar .fi-sidebar-group-btn {
    color: #fff;
}

.fi-sidebar .fi-sidebar-group-label {
    color: rgba(183, 196, 164, 0.78);
}

.fi-sidebar .fi-sidebar-item-btn,
.fi-sidebar .fi-sidebar-group-btn {
    border-radius: 0.75rem;
}

.fi-sidebar .fi-sidebar-item-btn:hover,
.fi-sidebar .fi-sidebar-group-btn:hover,
.fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
    background: rgba(255, 255, 255, 0.12);
}

.fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
    box-shadow: inset 3px 0 0 var(--payroll-sidebar-accent);
}
```

Ini spesifikasi minimal, bukan CSS final teruji. Header/drawer dan tombol collapse harus diperiksa kontrasnya secara terpisah; jangan menarget semua svg atau seluruh halaman. Pertahankan focus ring bawaan dan bedakan menu aktif selain dari warna saja.

## 4. Pemeriksaan visual

- Login masih layout dan komponen bawaan tanpa sidebar styling bocor.
- Desktop: item aktif jelas, teks terbaca, label grup tidak menabrak ikon.
- Mobile: drawer bisa dibuka/ditutup, scroll dan logout terjangkau, header tidak hilang.
- Menu setiap role sesuai permissions; label panjang seperti “Laporan Penggajian” tidak terpotong secara mengganggu.
- Tidak ada perubahan warna tombol/modal/topbar akibat selector terlalu luas.
