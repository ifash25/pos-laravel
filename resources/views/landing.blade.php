<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>KopiPOS â€” Sistem Kasir, Resep HPP &amp; Self-Order Modern untuk Kedai Kopi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        .num-tabular {
            font-variant-numeric: tabular-nums;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="bg-[#f6f4f0] text-stone-800 antialiased selection:bg-amber-200 selection:text-amber-950">
    <!-- Navbar Mobile-First -->
    <header class="sticky top-0 z-40 bg-stone-950/90 backdrop-blur-md text-amber-50 border-b border-amber-800/35">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="#" class="flex items-center gap-2.5 shrink-0">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-amber-700 font-extrabold text-white shadow-inner ring-1 ring-amber-300/30">K</span>
                <div>
                    <span class="font-extrabold text-base tracking-tight text-white">KopiPOS</span>
                    <span class="hidden sm:inline-block ml-1.5 text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-200 border border-amber-400/20">SaaS</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-amber-100/85">
                <a href="#fitur" class="hover:text-white transition">Fitur Utama</a>
                <a href="#paket" class="hover:text-white transition">Paket Layanan</a>
                <a href="#perbandingan" class="hover:text-white transition">Perbandingan</a>
                <a href="#mulai" class="hover:text-white transition">Mulai Sekarang</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                @if(Route::has('login'))
                    <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-amber-100 hover:bg-white/10 transition">Masuk</a>
                @endif
                <a href="#paket" class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-stone-950 shadow-sm transition">
                    Pilih Paket
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="relative overflow-hidden bg-gradient-to-b from-stone-950 via-amber-950 to-[#f6f4f0] text-white pt-10 pb-16 sm:pt-14 sm:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-500/15 border border-amber-400/30 text-amber-200 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Dirancang Khusus untuk Coffee Shop, Roastery &amp; Kedai Kekinian
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12] text-white">
                        Kasir Cepat, HPP Akurat, dan <span class="text-amber-400">Self-Order QR</span> dalam Satu Sistem
                    </h1>

                    <p class="text-sm sm:text-base text-stone-300 max-w-2xl mx-auto lg:mx-0 leading-relaxed">
                        Kelola shift kasir, struk termal 58mm &amp; 80mm, resep bahan baku otomatis, antrean barista KDS, hingga pemesanan QR meja langsung dari ponsel atau tablet tanpa ribet.
                    </p>

                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3 pt-1">
                        <a href="#paket" class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-400 hover:to-emerald-500 text-stone-950 font-extrabold text-sm shadow-lg shadow-emerald-950/30 transition text-center">
                            Lihat Detail Paket Layanan
                        </a>
                        <a href="#perbandingan" class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/15 text-white font-semibold text-sm transition text-center">
                            Bandingkan Fitur Paket
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-3 pt-3 max-w-lg mx-auto lg:mx-0">
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-3 text-left">
                            <div class="text-base sm:text-xl font-mono font-extrabold num-tabular text-amber-300">58 / 80mm</div>
                            <div class="text-[11px] text-stone-300 mt-0.5">Struk Termal Siap Cetak</div>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-3 text-left">
                            <div class="text-base sm:text-xl font-mono font-extrabold num-tabular text-emerald-300">Real-Time</div>
                            <div class="text-[11px] text-stone-300 mt-0.5">Potong Stok &amp; HPP</div>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-3 text-left">
                            <div class="text-base sm:text-xl font-mono font-extrabold num-tabular text-amber-200">Mobile-First</div>
                            <div class="text-[11px] text-stone-300 mt-0.5">HP, Tablet &amp; Desktop</div>
                        </div>
                    </div>
                </div>

                <!-- Preview Kartu Operasional -->
                <div class="lg:col-span-5">
                    <div class="bg-white text-stone-900 rounded-3xl p-5 sm:p-6 shadow-2xl border border-stone-200/80 space-y-4">
                        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Shift Aktif 08:00</span>
                                <h2 class="font-extrabold text-base text-stone-900 mt-1">Ringkasan Operasional Outlet</h2>
                            </div>
                            <span class="font-mono text-xs font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-xl">ADVANCE</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200/70">
                                <div class="text-[11px] font-semibold text-stone-500">Omzet Shift Ini</div>
                                <div class="text-lg font-mono font-extrabold num-tabular text-stone-900 mt-1">Rp 2.485.000</div>
                                <div class="text-[11px] text-emerald-700 font-medium mt-0.5">Tunai &amp; QRIS Sinkron</div>
                            </div>
                            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200/70">
                                <div class="text-[11px] font-semibold text-stone-500">Estimasi Margin</div>
                                <div class="text-lg font-mono font-extrabold num-tabular text-emerald-700 mt-1">64,2%</div>
                                <div class="text-[11px] text-stone-500 mt-0.5">HPP otomatis per cup</div>
                            </div>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/70 border border-amber-200/60">
                                <span class="font-semibold text-stone-800">#ORD-20261212-018 &bull; Meja A04</span>
                                <span class="font-mono font-bold text-amber-800">COOKING</span>
                            </div>
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-stone-50 border border-stone-200/70">
                                <span class="font-semibold text-stone-800">2x Es Kopi Aren Susu Oat</span>
                                <span class="font-mono font-bold num-tabular text-stone-900">Rp 56.000</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Fitur Utama -->
    <section id="fitur" class="max-w-7xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="max-w-2xl mb-8">
            <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Keunggulan Sistem</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-stone-900 tracking-tight mt-1">Dibangun untuk Kecepatan Kasir &amp; Kontrol Pemilik</h2>
            <p class="text-sm text-stone-600 mt-2">Setiap modul dirancang agar kasir, barista, dan owner dapat bekerja cepat tanpa kebingungan di jam ramai.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            <div class="bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs space-y-2">
                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-900 font-mono font-bold flex items-center justify-center text-sm">01</div>
                <h3 class="font-bold text-base text-stone-900">Kasir POS &amp; Struk Termal 58/80mm</h3>
                <p class="text-xs sm:text-sm text-stone-600 leading-relaxed">Buka/tutup shift, kalkulasi kembalian instan, nominal tunai cepat, riwayat transaksi shift aktif, dan pratinjau cetak struk 58mm atau 80mm.</p>
            </div>
            <div class="bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs space-y-2">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-900 font-mono font-bold flex items-center justify-center text-sm">02</div>
                <h3 class="font-bold text-base text-stone-900">Resep Bahan Baku, HPP &amp; Stok</h3>
                <p class="text-xs sm:text-sm text-stone-600 leading-relaxed">Hitung HPP per menu dan margin kotor secara otomatis, pantau stok minimum bahan baku, serta catat stok masuk, opname, dan waste.</p>
            </div>
            <div class="bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs space-y-2">
                <div class="w-10 h-10 rounded-2xl bg-stone-900 text-amber-300 font-mono font-bold flex items-center justify-center text-sm">03</div>
                <h3 class="font-bold text-base text-stone-900">Layar KDS &amp; Self-Order QR Meja</h3>
                <p class="text-xs sm:text-sm text-stone-600 leading-relaxed">Pisahkan antrean per stasiun (Bar Kopi, Kitchen, Umum) dengan status Racik, Siap, dan Sajikan, serta dukung pemesanan mandiri via QR meja.</p>
            </div>
        </div>
    </section>

    <!-- Detail Setiap Paket Layanan -->
    <section id="paket" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-16">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Detail Paket Layanan</span>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-stone-900 tracking-tight mt-1">Pilih Paket Sesuai Skala Kedai Anda</h2>
            <p class="text-sm text-stone-600 mt-2">Mulai dari operasional kasir harian hingga alur multi-stasiun KDS dan self-order QR meja. Paket dapat ditingkatkan sewaktu-waktu.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
            <!-- Paket BASIC -->
            <div class="bg-white rounded-3xl border border-stone-200/90 p-6 shadow-xs flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full bg-stone-100 text-stone-800 font-mono text-xs font-bold">BASIC</span>
                        <span class="text-xs font-semibold text-stone-500">Kedai Rintisan</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-extrabold text-stone-900">Paket Basic</h3>
                        <p class="text-xs text-stone-500 mt-1">Fokus pada kecepatan transaksi kasir, rekonsiliasi shift, dan cetak struk termal harian.</p>
                    </div>
                    <div class="bg-stone-50 rounded-2xl p-4 border border-stone-200/70">
                        <div class="text-2xl font-mono font-extrabold num-tabular text-stone-900">Rp {{ number_format((float) ($plans['BASIC']->price ?? 149000), 0, ',', '.') }} <span class="text-xs font-sans font-semibold text-stone-500">/ bulan</span></div>
                        <div class="text-[11px] text-stone-500 mt-1">1 Outlet &bull; Kasir POS &amp; Backoffice Dasar</div>
                    </div>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-stone-700 pt-1">
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Kasir POS Lengkap:</strong> Buka/tutup shift, kalkulasi kembalian, metode tunai &amp; non-tunai, serta riwayat transaksi shift aktif.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Struk Termal 58mm &amp; 80mm:</strong> Pratinjau &amp; cetak langsung dengan pengalih lebar kertas 58mm/80mm.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Katalog Menu &amp; Varian:</strong> Harga Dine In dan Takeaway beserta switch staf cepat menggunakan PIN 6 digit.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Laporan Ringkas Owner:</strong> Pantau omzet harian, jumlah order, dan daftar meja outlet.</span></li>
                    </ul>
                </div>
                <div class="pt-6">
                    <a href="#mulai" onclick="selectPackage('BASIC')" class="block w-full py-3 rounded-2xl bg-stone-900 hover:bg-stone-800 text-white font-bold text-sm text-center transition">
                        Mulai dengan Basic
                    </a>
                </div>
            </div>

            <!-- Paket PRO (Unggulan) -->
            <div class="bg-white rounded-3xl border-2 border-amber-600 p-6 shadow-lg ring-4 ring-amber-500/10 flex flex-col justify-between relative">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-900 font-mono text-xs font-bold">PRO</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-600 text-white text-[11px] font-bold">Paling Populer</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-extrabold text-stone-900">Paket Pro</h3>
                        <p class="text-xs text-stone-500 mt-1">Kontrol penuh biaya bahan baku (HPP), margin keuntungan, dan stok inventaris secara otomatis.</p>
                    </div>
                    <div class="bg-amber-50/70 rounded-2xl p-4 border border-amber-200/80">
                        <div class="text-2xl font-mono font-extrabold num-tabular text-stone-950">Rp {{ number_format((float) ($plans['PRO']->price ?? 279000), 0, ',', '.') }} <span class="text-xs font-sans font-semibold text-stone-600">/ bulan</span></div>
                        <div class="text-[11px] text-amber-900 font-medium mt-1">Semua fitur BASIC + Resep HPP &amp; Manajemen Stok</div>
                    </div>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-stone-700 pt-1">
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Resep Bahan Baku &amp; Kalkulasi HPP:</strong> Hitung HPP per produk dan persentase margin kotor secara otomatis.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Inventaris &amp; Alert Stok Menipis:</strong> Pencatatan stok masuk, opname, dan waste dengan notifikasi batas minimum.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Analitik Laba Kotor Harian:</strong> Bandingkan omzet, total HPP resep, dan estimasi laba kotor di dashboard owner.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&#10003;</span><span><strong>Dukungan Member &amp; Kode Promo:</strong> Kelola data pelanggan member serta kode promo diskon di kasir.</span></li>
                    </ul>
                </div>
                <div class="pt-6">
                    <a href="#mulai" onclick="selectPackage('PRO')" class="block w-full py-3 rounded-2xl bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white font-bold text-sm text-center shadow-md transition">
                        Pilih Paket Pro
                    </a>
                </div>
            </div>

            <!-- Paket ADVANCE -->
            <div class="bg-stone-950 text-amber-50 rounded-3xl border border-amber-700/50 p-6 shadow-xl flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 font-mono text-xs font-bold">ADVANCE</span>
                        <span class="text-xs font-semibold text-emerald-300">Full Digital &amp; KDS</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-extrabold text-white">Paket Advance</h3>
                        <p class="text-xs text-stone-300 mt-1">Solusi lengkap dengan Layar KDS Barista/Kitchen serta pemesanan mandiri pelanggan lewat QR Code meja.</p>
                    </div>
                    <div class="bg-white/5 rounded-2xl p-4 border border-white/10">
                        <div class="text-2xl font-mono font-extrabold num-tabular text-amber-300">Rp {{ number_format((float) ($plans['ADVANCE']->price ?? 449000), 0, ',', '.') }} <span class="text-xs font-sans font-semibold text-stone-400">/ bulan</span></div>
                        <div class="text-[11px] text-emerald-300 font-medium mt-1">Semua fitur PRO + Layar KDS &amp; Self-Order QR</div>
                    </div>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-stone-200 pt-1">
                        <li class="flex items-start gap-2"><span class="text-emerald-400 font-bold">&#10003;</span><span><strong>Layar KDS Multi-Stasiun:</strong> Antrean pesanan terpisah untuk Bar Kopi, Kitchen, dan Umum dengan status Racik, Siap, dan Sajikan.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-400 font-bold">&#10003;</span><span><strong>Self-Order QR Per Meja:</strong> Pelanggan pindai QR meja untuk melihat menu dan memesan langsung beserta fitur reset token QR.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-400 font-bold">&#10003;</span><span><strong>Akses Multi-Peran (Owner, Kasir, Barista):</strong> Hak akses terarah dan pergantian cepat antar staf menggunakan PIN 6 digit.</span></li>
                        <li class="flex items-start gap-2"><span class="text-emerald-400 font-bold">&#10003;</span><span><strong>Prioritas Onboarding &amp; Panduan Operasional:</strong> Pendampingan setup awal menu, resep, dan alur cetak struk/KDS.</span></li>
                    </ul>
                </div>
                <div class="pt-6">
                    <a href="#mulai" onclick="selectPackage('ADVANCE')" class="block w-full py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-400 hover:to-emerald-500 text-stone-950 font-extrabold text-sm text-center shadow-md transition">
                        Pilih Paket Advance
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Tabel Perbandingan Fitur -->
    <section id="perbandingan" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="bg-white rounded-3xl border border-stone-200/80 p-5 sm:p-7 shadow-xs">
            <div class="mb-5">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Matriks Fitur</span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight mt-0.5">Perbandingan Lengkap Paket BASIC, PRO &amp; ADVANCE</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[600px]">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-3 pr-4">Fitur / Modul</th>
                            <th class="py-3 px-4 text-center">BASIC</th>
                            <th class="py-3 px-4 text-center text-amber-800">PRO</th>
                            <th class="py-3 pl-4 text-center text-emerald-700">ADVANCE</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-xs sm:text-sm">
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3 pr-4 font-semibold text-stone-900">Kasir POS, Shift &amp; Struk Termal 58/80mm</td>
                            <td class="py-3 px-4 text-center font-mono text-emerald-700 font-bold">Lengkap</td>
                            <td class="py-3 px-4 text-center font-mono text-emerald-700 font-bold">Lengkap</td>
                            <td class="py-3 pl-4 text-center font-mono text-emerald-700 font-bold">Lengkap</td>
                        </tr>
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3 pr-4 font-semibold text-stone-900">Switch Staf Cepat (PIN 6 Digit)</td>
                            <td class="py-3 px-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                            <td class="py-3 px-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                            <td class="py-3 pl-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                        </tr>
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3 pr-4 font-semibold text-stone-900">Resep Bahan Baku, HPP &amp; Margin Menu</td>
                            <td class="py-3 px-4 text-center text-stone-400 font-mono">&mdash;</td>
                            <td class="py-3 px-4 text-center font-mono text-emerald-700 font-bold">Otomatis</td>
                            <td class="py-3 pl-4 text-center font-mono text-emerald-700 font-bold">Otomatis</td>
                        </tr>
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3 pr-4 font-semibold text-stone-900">Inventaris Stok, Opname, Waste &amp; Alert</td>
                            <td class="py-3 px-4 text-center text-stone-400 font-mono">&mdash;</td>
                            <td class="py-3 px-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                            <td class="py-3 pl-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                        </tr>
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3 pr-4 font-semibold text-stone-900">Layar KDS Barista / Kitchen per Stasiun</td>
                            <td class="py-3 px-4 text-center text-stone-400 font-mono">&mdash;</td>
                            <td class="py-3 px-4 text-center text-stone-400 font-mono">&mdash;</td>
                            <td class="py-3 pl-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                        </tr>
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3 pr-4 font-semibold text-stone-900">Self-Order QR Meja &amp; Reset Token QR</td>
                            <td class="py-3 px-4 text-center text-stone-400 font-mono">&mdash;</td>
                            <td class="py-3 px-4 text-center text-stone-400 font-mono">&mdash;</td>
                            <td class="py-3 pl-4 text-center font-mono text-emerald-700 font-bold">Ya</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Form Minat / Aktivasi Paket -->
    <section id="mulai" class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 pb-16">
        <div class="bg-gradient-to-br from-stone-950 via-amber-950 to-stone-900 text-white rounded-3xl p-6 sm:p-10 shadow-xl border border-amber-800/40 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-3">
                <span class="inline-block px-3 py-1 rounded-full bg-amber-500/20 text-amber-200 border border-amber-400/25 text-xs font-semibold">Siap Digunakan Hari Ini</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Aktifkan KopiPOS untuk Kedai Anda</h2>
                <p class="text-sm text-stone-300 leading-relaxed">
                    Pilih paket yang sesuai dengan kebutuhan operasional Anda. Tim kami membantu penyiapan awal kategori menu, struktur meja, dan konfigurasi printer struk termal.
                </p>
            </div>

            <form onsubmit="handleLeadSubmit(event)" class="lg:col-span-6 bg-white text-stone-900 rounded-2xl p-5 sm:p-6 space-y-3.5 shadow-lg">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Nama Kedai / Outlet</label>
                        <input id="leadCafeName" type="text" required placeholder="Kopi Senja Nusantara"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3.5 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Nomor WhatsApp</label>
                        <input id="leadPhone" type="tel" required placeholder="08xxxxxxxxxx"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3.5 py-2.5 font-mono focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    </div>
                </div>
                <div class="text-sm">
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Paket Layanan Dipilih</label>
                    <select id="leadPackage" class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3.5 py-2.5 font-bold text-stone-900 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                        <option value="BASIC">BASIC &mdash; Rp {{ number_format((float) ($plans['BASIC']->price ?? 149000), 0, ',', '.') }} / bulan (Kasir POS &amp; Struk 58/80mm)</option>
                        <option value="PRO" selected>PRO &mdash; Rp {{ number_format((float) ($plans['PRO']->price ?? 279000), 0, ',', '.') }} / bulan (+ Resep HPP &amp; Stok Inventaris)</option>
                        <option value="ADVANCE">ADVANCE &mdash; Rp {{ number_format((float) ($plans['ADVANCE']->price ?? 449000), 0, ',', '.') }} / bulan (+ Layar KDS &amp; Self-Order QR)</option>
                    </select>
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-bold text-sm shadow-sm transition">
                    Ajukan Aktivasi Paket
                </button>
                <p id="leadFeedback" class="hidden text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3.5 py-2.5"></p>
            </form>
        </div>
    </section>

    <footer class="border-t border-stone-200 bg-white py-6 text-xs text-stone-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="font-semibold text-stone-700">KopiPOS Platform &bull; Sistem Kasir &amp; Manajemen Kedai Kopi</div>
            <div class="font-mono">BASIC &bull; PRO &bull; ADVANCE</div>
        </div>
    </footer>

    <script>
        function selectPackage(code) {
            const select = document.getElementById('leadPackage');
            if (select) select.value = code;
        }

        function handleLeadSubmit(e) {
            e.preventDefault();
            const cafe = document.getElementById('leadCafeName').value.trim();
            const pkg = document.getElementById('leadPackage').value;
            const box = document.getElementById('leadFeedback');
            box.textContent = 'Permintaan paket ' + pkg + ' untuk "' + cafe + '" telah dicatat. Silakan lanjutkan login atau hubungi admin untuk aktivasi tenant.';
            box.classList.remove('hidden');
        }
    </script>
</body>
</html>
