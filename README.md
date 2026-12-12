# KopiPOS - Multi-Tenant SaaS Point of Sale

KopiPOS adalah aplikasi Point of Sale (POS) berbasis web yang dirancang khusus untuk kafe dan coffee shop. Aplikasi ini dibangun dengan arsitektur **Multi-Tenant SaaS**, memungkinkan satu instalasi untuk melayani banyak kafe (tenant) secara terisolasi.

## Fitur Utama

- **Multi-Tenant Architecture**: Isolasi data antar kafe (tenant) secara otomatis menggunakan Global Scope.
- **Sistem Langganan (SaaS)**: Manajemen paket (Basic, Pro, Advance) dengan pembatasan fitur otomatis.
- **POS Kasir**: Antarmuka kasir responsif, manajemen shift (buka/tutup kas), kalkulasi pajak otomatis, dan dukungan multi-metode pembayaran.
- **KDS (Kitchen Display System)**: Layar dapur/bar untuk memantau status pesanan secara real-time.
- **Backoffice Owner**:
  - Manajemen katalog menu (termasuk unggah foto produk).
  - Manajemen Inventaris & Bahan Baku.
  - Kalkulasi HPP (Harga Pokok Penjualan) otomatis berbasis resep dinamis.
  - Laporan transaksi komprehensif (omzet, laba kotor, metode bayar).
- **QR Self-Order**: Pelanggan dapat memesan langsung dari meja dengan memindai QR code.
- **Keamanan & Audit**:
  - Void/Refund transaksi yang aman (memerlukan persetujuan PIN Owner).
  - Pencegahan manipulasi stok lintas shift.

## Tech Stack

- **Backend**: Laravel 13 (PHP 8.3+)
- **Frontend**: Blade, Tailwind CSS (via CDN), Vanilla JavaScript
- **Database**: SQLite (default) / MySQL
- **Build Tool**: Vite

## Cara Instalasi

1. Clone repository ini.
2. Jalankan `composer install` untuk menginstal dependensi PHP.
3. Jalankan `npm install` untuk menginstal dependensi Node.js.
4. Copy file environment:
   ```bash
   cp .env.example .env
   ```
5. Generate application key:
   ```bash
   php artisan key:generate
   ```
6. Jalankan migrasi database beserta data demo (seeder):
   ```bash
   php artisan migrate --seed
   ```
7. Buat tautan storage (untuk upload gambar produk):
   ```bash
   php artisan storage:link
   ```
8. Jalankan server lokal:
   ```bash
   npm run dev
   php artisan serve
   ```

## Akun Demo

Setelah menjalankan seeder, Anda dapat menggunakan akun berikut untuk mencoba aplikasi:

| Role | Email | Password | PIN Staf |
|------|-------|----------|----------|
| **Superadmin** | `superadmin@kopipos.id` | `password` | - |
| **Owner** | `owner@kopisenja.id` | `password` | `111111` |
| **Kasir** | `kasir@kopisenja.id` | `password` | `222222` |
| **Barista** | `barista@kopisenja.id` | `password` | `333333` |

*Catatan: Domain utama digunakan untuk Superadmin. Untuk masuk ke area Kafe (Tenant), akses `/login?tenant=kopisenja`.*
