@extends('layouts.app', ['title' => 'Backoffice Owner - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
@php
    $grossProfit = $todayRevenue - $todayHpp;
    $grossMarginPct = $todayRevenue > 0 ? ($grossProfit / $todayRevenue) * 100 : 0;
    $planCode = $tenant->plan?->code ?? 'BASIC';
@endphp

<div class="space-y-6">
    <!-- Header Ringkas Backoffice -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Backoffice Owner</h1>
            <p class="text-xs sm:text-sm text-stone-500">Kelola menu, resep HPP, stok &amp; biaya bahan baku, serta akses QR meja pelanggan.</p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200/80 text-amber-900 text-xs font-bold">
                Paket {{ $planCode }}
            </span>
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-stone-100 text-stone-700 text-xs font-medium">
                {{ $tenant->name ?? 'Kafe' }}
            </span>
        </div>
    </div>

    <!-- KPI Ringkasan Hari Ini -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Omzet Hari Ini</div>
            <div class="text-lg sm:text-2xl font-mono font-extrabold num-tabular text-stone-900 mt-1.5">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
            <div class="text-xs font-medium text-emerald-700 mt-1.5"><span class="font-mono num-tabular">{{ $todayOrderCount }}</span> transaksi lunas</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Total HPP Hari Ini</div>
            <div class="text-lg sm:text-2xl font-mono font-extrabold num-tabular text-amber-800 mt-1.5">Rp {{ number_format($todayHpp, 0, ',', '.') }}</div>
            <div class="text-xs text-stone-500 mt-1.5">Berdasarkan resep bahan</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Estimasi Laba Kotor</div>
            <div class="text-lg sm:text-2xl font-mono font-extrabold num-tabular {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-700' }} mt-1.5">
                Rp {{ number_format($grossProfit, 0, ',', '.') }}
            </div>
            <div class="text-xs font-medium text-stone-600 mt-1.5">Margin <span class="font-mono num-tabular font-semibold">{{ number_format($grossMarginPct, 1) }}%</span></div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Stok Menipis</div>
            <div class="text-lg sm:text-2xl font-mono font-extrabold num-tabular {{ $lowStockIngredients->isNotEmpty() ? 'text-red-600' : 'text-stone-900' }} mt-1.5">
                {{ $lowStockIngredients->count() }} Bahan
            </div>
            <div class="text-xs text-stone-500 mt-1.5">
                @if($lowStockIngredients->isNotEmpty())
                    {{ $lowStockIngredients->pluck('name')->take(2)->implode(', ') }}
                @else
                    Semua stok aman
                @endif
            </div>
        </div>
    </div>

    <!-- Tabs Navigasi -->
    <div class="border-b border-stone-200 mb-2">
        <nav class="flex gap-6 -mb-px overflow-x-auto no-scrollbar" aria-label="Tabs">
            <button type="button" onclick="switchTab('menu')" id="tab-btn-menu" class="tab-btn py-3 px-1 border-b-2 text-sm transition-colors whitespace-nowrap border-amber-600 text-amber-800 font-bold">
                Menu &amp; Resep
            </button>
            <button type="button" onclick="switchTab('inventory')" id="tab-btn-inventory" class="tab-btn py-3 px-1 border-b-2 text-sm transition-colors whitespace-nowrap border-transparent text-stone-500 hover:text-stone-800 hover:border-stone-300 font-semibold">
                Inventaris Bahan
            </button>
            <button type="button" onclick="switchTab('tables')" id="tab-btn-tables" class="tab-btn py-3 px-1 border-b-2 text-sm transition-colors whitespace-nowrap border-transparent text-stone-500 hover:text-stone-800 hover:border-stone-300 font-semibold">
                Meja &amp; QR
            </button>
            <button type="button" onclick="switchTab('staff')" id="tab-btn-staff" class="tab-btn py-3 px-1 border-b-2 text-sm transition-colors whitespace-nowrap border-transparent text-stone-500 hover:text-stone-800 hover:border-stone-300 font-semibold">
                Manajemen Staf
            </button>
        </nav>
    </div>

    <!-- TAB 1: MENU & RESEP -->
    <div id="tab-menu" class="tab-content space-y-4">
        <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Daftar Menu</h2>
                    <p class="text-xs text-stone-500">Kelola detail menu, foto, harga, dan komposisi resep HPP.</p>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('owner.hpp.recalculate') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 border border-amber-300 text-amber-950 text-xs font-bold transition">
                            Hitung Ulang Semua HPP
                        </button>
                    </form>
                    <button type="button" onclick="document.getElementById('addProductModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-xs font-bold shadow-xs transition">
                        + Tambah Menu
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[800px]">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-3 pr-3">Produk</th>
                            <th class="py-3 px-3 text-right">Harga Jual</th>
                            <th class="py-3 px-3 text-right">HPP Resep</th>
                            <th class="py-3 px-3 text-center">Margin</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($products as $product)
                            @php
                                $margin = $product->base_price > 0 ? (($product->base_price - $product->hpp) / $product->base_price) * 100 : 0;
                            @endphp
                            <tr class="hover:bg-stone-50/80 transition align-middle">
                                <td class="py-3 pr-3">
                                    <div class="flex items-center gap-3">
                                        @if($product->image)
                                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-14 h-14 rounded-xl object-cover border border-stone-200 shrink-0">
                                        @else
                                            <div class="w-14 h-14 rounded-xl bg-stone-100 border border-stone-200 flex items-center justify-center shrink-0 text-stone-400">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-bold text-stone-900">{{ $product->name }}</div>
                                            <div class="text-xs text-stone-500 mt-0.5">{{ $product->category->name ?? '-' }} &bull; <span class="font-mono text-stone-400">{{ $product->sku }}</span></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-semibold num-tabular text-stone-900 whitespace-nowrap">
                                    Rp {{ number_format($product->base_price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-amber-800 font-bold num-tabular whitespace-nowrap">
                                    Rp {{ number_format($product->hpp, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-mono font-bold num-tabular {{ $margin >= 50 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ number_format($margin, 1) }}%
                                    </span>
                                </td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button"
                                            class="recipe-btn px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200/80 text-amber-900 text-xs font-semibold transition"
                                            data-action="{{ route('owner.products.recipes', $product) }}"
                                            data-name="{{ $product->name }}"
                                            data-recipes="{{ json_encode($product->recipes) }}"
                                            data-ingredients="{{ json_encode($ingredients) }}">
                                            Atur Resep
                                        </button>
                                        <button type="button"
                                            class="edit-product-btn px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold transition"
                                            data-action="{{ route('owner.products.update', $product) }}"
                                            data-name="{{ $product->name }}"
                                            data-category-id="{{ $product->category_id }}"
                                            data-sku="{{ $product->sku }}"
                                            data-base-price="{{ (float) $product->base_price }}"
                                            data-takeaway-price="{{ (float) $product->takeaway_price }}"
                                            data-hpp="{{ (float) $product->hpp }}"
                                            data-image="{{ $product->image ? asset('storage/' . $product->image) : '' }}">
                                            Edit
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: INVENTARIS BAHAN -->
    <div id="tab-inventory" class="tab-content space-y-4 hidden">
        <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Inventaris Bahan Baku</h2>
                    <p class="text-xs text-stone-500">Pantau sisa stok, perbarui harga per satuan, dan catat mutasi barang.</p>
                </div>
                <button type="button" onclick="document.getElementById('addIngredientModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-xs font-bold shadow-xs transition">
                    + Tambah Bahan
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($ingredients as $ingredient)
                    @php $isLow = $ingredient->stock_qty <= $ingredient->min_stock; @endphp
                    <div class="border border-stone-200 rounded-2xl p-4 {{ $isLow ? 'bg-red-50/30 border-red-200' : 'bg-stone-50/50' }}">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <div class="font-bold text-stone-900 text-base">{{ $ingredient->name }}</div>
                                <div class="text-[11px] text-stone-500 font-mono">Min: {{ number_format($ingredient->min_stock, 0, ',', '.') }} {{ $ingredient->unit }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-[10px] uppercase font-bold text-stone-400 tracking-wider">Stok Saat Ini</div>
                                <div class="font-mono num-tabular font-bold text-lg {{ $isLow ? 'text-red-600' : 'text-emerald-700' }}">
                                    {{ number_format($ingredient->stock_qty, 0, ',', '.') }} <span class="text-xs text-stone-500 font-sans">{{ $ingredient->unit }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3 pt-3 border-t border-stone-200/60">
                            <form method="POST" action="{{ route('owner.ingredients.update', $ingredient) }}" class="grid grid-cols-2 gap-2 text-xs">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="name" value="{{ $ingredient->name }}">
                                <input type="hidden" name="unit" value="{{ $ingredient->unit }}">
                                <div>
                                    <label class="block text-[10px] text-stone-500 mb-1">Harga/{{ $ingredient->unit }}</label>
                                    <input type="number" name="cost_per_unit" min="0" step="0.01" value="{{ (float) $ingredient->cost_per_unit }}" required class="w-full rounded-lg border border-stone-300 px-2 py-1.5 font-mono num-tabular">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-stone-500 mb-1">Min. Stok</label>
                                    <input type="number" name="min_stock" min="0" step="0.01" value="{{ (float) $ingredient->min_stock }}" required class="w-full rounded-lg border border-stone-300 px-2 py-1.5 font-mono num-tabular">
                                </div>
                                <div class="col-span-2 flex items-center justify-between mt-1">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="recalculate_hpp" value="1" checked class="rounded border-stone-300 text-amber-700 focus:ring-amber-600">
                                        <span class="text-[11px] text-stone-600 font-medium">Sinkron HPP</span>
                                    </label>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-stone-900 text-white text-[11px] font-semibold transition">Update Data</button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('owner.ingredients.stock', $ingredient) }}" class="flex items-end gap-1.5 text-xs bg-white p-2 rounded-xl border border-stone-200/60">
                                @csrf
                                <div class="flex-1">
                                    <label class="block text-[10px] text-stone-500 mb-1">Penyesuaian Stok</label>
                                    <select name="type" class="w-full rounded-lg border border-stone-300 px-2 py-1 text-[11px]">
                                        <option value="purchase">Masuk (+)</option>
                                        <option value="adjustment">Opname (=)</option>
                                        <option value="waste">Waste (-)</option>
                                    </select>
                                </div>
                                <div class="w-16">
                                    <input type="number" name="qty_change" step="0.01" required placeholder="Qty" class="w-full rounded-lg border border-stone-300 px-2 py-1 font-mono num-tabular text-[11px]">
                                </div>
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-700 hover:bg-amber-800 text-white font-semibold shrink-0 text-[11px] transition">Simpan</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- TAB 3: MEJA & QR -->
    <div id="tab-tables" class="tab-content space-y-4 hidden">
        <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="mb-4">
                <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Meja &amp; Self-Order QR</h2>
                <p class="text-xs text-stone-500">Kelola token QR untuk pemesanan mandiri pelanggan di meja.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($tables as $table)
                    <div class="flex flex-col justify-between gap-3 p-4 rounded-2xl border border-stone-200/80 bg-stone-50/50">
                        <div>
                            <div class="font-bold text-stone-900 text-lg">{{ $table->number }}</div>
                            <div class="text-stone-600 font-medium text-sm">{{ $table->name }}</div>
                            <div class="text-xs text-stone-500 mt-1">Kapasitas {{ $table->capacity }} org {{ $table->zone ? ' â€¢ ' . $table->zone : '' }}</div>
                            @if(($planCode === 'ADVANCE') && $table->qrCode)
                                <a href="{{ route('qr.menu', $table->qrCode->token) }}" target="_blank" class="inline-flex items-center gap-1 text-amber-700 text-xs font-semibold hover:underline mt-2">
                                    Buka Link QR &rarr;
                                </a>
                            @endif
                        </div>
                        @if($planCode === 'ADVANCE')
                            <form method="POST" action="{{ route('owner.tables.qr', $table) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="w-full py-2 rounded-xl bg-white hover:bg-stone-100 border border-stone-300 text-stone-800 text-xs font-semibold shadow-xs transition">
                                    Reset Token QR
                                </button>
                            </form>
                        @else
                            <div class="mt-2 text-center py-2 rounded-xl bg-stone-100 text-stone-500 text-[11px] font-medium">
                                QR Tersedia di ADVANCE
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- TAB 4: MANAJEMEN STAF -->
    <div id="tab-staff" class="tab-content space-y-4 hidden">
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- Form Tambah Staf -->
            <div class="xl:col-span-4 bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs">
                <div class="mb-4">
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Tambah Staf Baru</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Daftarkan akun Kasir atau Barista untuk kafe Anda.</p>
                </div>
                <form method="POST" action="{{ route('owner.staff.store') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required placeholder="Mis. Budi Santoso" class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Email Login</label>
                        <input type="email" name="email" required placeholder="budi@kopi.id" class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Password</label>
                            <input type="password" name="password" minlength="8" required placeholder="Min 8 char" class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">PIN (6 Digit)</label>
                            <input type="text" name="pin" maxlength="6" pattern="\d{6}" required placeholder="123456" class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 font-mono focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Posisi / Role</label>
                        <select name="role" class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                            <option value="kasir">Kasir</option>
                            <option value="barista">Barista</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-stone-900 hover:bg-stone-800 text-white font-bold text-sm shadow-sm transition mt-2">
                        Tambah Staf
                    </button>
                </form>
            </div>

            <!-- Daftar Staf -->
            <div class="xl:col-span-8 bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs">
                <div class="mb-4">
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Daftar Staf Kafe</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Kelola akses kasir dan barista Anda di sini.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                            <tr>
                                <th class="py-3 pr-3">Nama Staf</th>
                                <th class="py-3 px-3">Posisi</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse($staffs as $staff)
                                <tr class="hover:bg-stone-50/80 transition">
                                    <td class="py-3 pr-3">
                                        <div class="font-bold text-stone-900">{{ $staff->name }}</div>
                                        <div class="text-xs text-stone-500 mt-0.5">{{ $staff->email }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-xs">
                                        <span class="font-bold uppercase tracking-wider text-stone-700">{{ $staff->role }}</span>
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($staff->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-xs font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-stone-100 text-stone-500 border border-stone-200 text-xs font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span> Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 pl-3 text-right">
                                        @if($staff->is_active)
                                            <form method="POST" action="{{ route('owner.staff.destroy', $staff) }}" onsubmit="return confirm('Yakin ingin menonaktifkan akses staf ini?')" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition">
                                                    Nonaktifkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-stone-400 italic">Akses dicabut</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs text-stone-400">Belum ada staf yang didaftarkan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->

<!-- Modal Tambah Produk -->
<div id="addProductModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-stone-200/80 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-lg text-stone-900">Tambah Menu Baru</h3>
            <button type="button" onclick="document.getElementById('addProductModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('owner.products.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Kategori</label>
                <select name="category_id" required class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Produk</label>
                <input type="text" name="name" required placeholder="Contoh: Es Kopi Aren Susu Oat" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Harga Dine In</label>
                    <input type="number" name="base_price" min="0" step="500" required placeholder="24000" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Harga Takeaway</label>
                    <input type="number" name="takeaway_price" min="0" step="500" placeholder="25000" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">HPP Awal (Opsional)</label>
                <input type="number" name="hpp" min="0" step="100" value="0" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Foto Menu (Opsional)</label>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200 transition">
                <p class="text-[11px] text-stone-500 mt-1">Maks 2MB. Format: JPG, PNG, WEBP.</p>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('addProductModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-sm transition">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Produk -->
<div id="editProductModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-stone-200/80 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-lg text-stone-900">Edit Menu</h3>
            <button type="button" onclick="document.getElementById('editProductModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <form id="editProductForm" method="POST" enctype="multipart/form-data" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Kategori</label>
                <select name="category_id" id="editCategoryId" required class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Produk</label>
                <input type="text" name="name" id="editName" required class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">SKU</label>
                <input type="text" name="sku" id="editSku" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Harga Dine In</label>
                    <input type="number" name="base_price" id="editBasePrice" min="0" step="500" required class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Harga Takeaway</label>
                    <input type="number" name="takeaway_price" id="editTakeawayPrice" min="0" step="500" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">HPP</label>
                <input type="number" name="hpp" id="editHpp" min="0" step="100" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Ganti Foto Menu</label>
                <div id="currentImagePreview" class="hidden mb-2">
                    <img id="editImagePreview" src="" alt="Current" class="w-20 h-20 rounded-xl object-cover border border-stone-200">
                </div>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200 transition">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('editProductModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-sm transition">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Atur Resep Dinamis -->
<div id="recipeModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-stone-200/80 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="font-bold text-lg text-stone-900">Atur Resep HPP</h3>
                <p class="text-xs text-stone-500" id="recipeProductName">-</p>
            </div>
            <button type="button" onclick="document.getElementById('recipeModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <form id="recipeForm" method="POST" class="space-y-3 text-sm">
            @csrf
            @method('PUT')
            <div id="recipeRows" class="space-y-2">
                <!-- Rows will be injected here -->
            </div>
            <button type="button" onclick="addRecipeRow()" class="w-full py-2 rounded-xl border-2 border-dashed border-stone-300 text-stone-600 text-xs font-bold hover:bg-stone-50 transition">
                + Tambah Bahan
            </button>
            <div class="flex gap-2 pt-3 border-t border-stone-100">
                <button type="button" onclick="document.getElementById('recipeModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-sm transition">Simpan Resep</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Bahan Baku -->
<div id="addIngredientModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-stone-200/80 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-lg text-stone-900">Tambah Bahan Baku Baru</h3>
            <button type="button" onclick="document.getElementById('addIngredientModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('owner.ingredients.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Bahan</label>
                <input type="text" name="name" required placeholder="Mis. Susu Oat" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Satuan</label>
                    <input type="text" name="unit" required placeholder="ml / gr / pcs" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Harga/Unit</label>
                    <input type="number" name="cost_per_unit" min="0" step="0.01" required placeholder="0" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Stok Awal</label>
                    <input type="number" name="stock_qty" min="0" step="0.01" required placeholder="0" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Min. Stok</label>
                    <input type="number" name="min_stock" min="0" step="0.01" required placeholder="0" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('addIngredientModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-sm transition">Simpan Bahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Javascript untuk Interaksi Dinamis -->
<script>
    // --- 0. Tab Logic ---
    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.getElementById('tab-' + tabId).classList.remove('hidden');

        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.className = 'tab-btn py-3 px-1 border-b-2 text-sm transition-colors whitespace-nowrap border-transparent text-stone-500 hover:text-stone-800 hover:border-stone-300 font-semibold';
        });
        document.getElementById('tab-btn-' + tabId).className = 'tab-btn py-3 px-1 border-b-2 text-sm transition-colors whitespace-nowrap border-amber-600 text-amber-800 font-bold';
    }

    // --- 1. Edit Produk ---
    document.querySelectorAll('.edit-product-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = document.getElementById('editProductForm');
            form.setAttribute('action', btn.dataset.action);
            document.getElementById('editCategoryId').value = btn.dataset.categoryId;
            document.getElementById('editName').value = btn.dataset.name;
            document.getElementById('editSku').value = btn.dataset.sku;
            document.getElementById('editBasePrice').value = btn.dataset.basePrice;
            document.getElementById('editTakeawayPrice').value = btn.dataset.takeawayPrice;
            document.getElementById('editHpp').value = btn.dataset.hpp;

            const previewWrap = document.getElementById('currentImagePreview');
            const previewImg = document.getElementById('editImagePreview');
            if (btn.dataset.image) {
                previewImg.src = btn.dataset.image;
                previewWrap.classList.remove('hidden');
            } else {
                previewWrap.classList.add('hidden');
            }
            document.getElementById('editProductModal').classList.remove('hidden');
        });
    });

    // --- 2. Atur Resep Dinamis ---
    let globalIngredients = [];

    function addRecipeRow(ingredientId = '', qty = '') {
        const container = document.getElementById('recipeRows');
        const index = container.children.length;
        
        let options = '<option value="">-- Pilih Bahan --</option>';
        globalIngredients.forEach(ing => {
            const selected = ing.id == ingredientId ? 'selected' : '';
            options += `<option value="${ing.id}" ${selected}>${ing.name} (${ing.unit})</option>`;
        });

        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <select name="recipes[${index}][ingredient_id]" required class="flex-1 rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-2 text-xs focus:ring-2 focus:ring-amber-600 focus:outline-none">
                ${options}
            </select>
            <input type="number" name="recipes[${index}][qty]" step="0.01" min="0.001" required value="${qty}" placeholder="Qty" class="w-20 rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-2 text-xs font-mono num-tabular focus:ring-2 focus:ring-amber-600 focus:outline-none">
            <button type="button" onclick="this.parentElement.remove(); reindexRecipes();" class="w-8 h-8 rounded-xl bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center font-bold shrink-0 transition">&times;</button>
        `;
        container.appendChild(row);
    }

    function reindexRecipes() {
        const container = document.getElementById('recipeRows');
        Array.from(container.children).forEach((row, index) => {
            const select = row.querySelector('select');
            const input = row.querySelector('input');
            select.name = `recipes[${index}][ingredient_id]`;
            input.name = `recipes[${index}][qty]`;
        });
    }

    document.querySelectorAll('.recipe-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = document.getElementById('recipeForm');
            form.setAttribute('action', btn.dataset.action);
            document.getElementById('recipeProductName').textContent = btn.dataset.name;
            
            globalIngredients = JSON.parse(btn.dataset.ingredients);
            const recipes = JSON.parse(btn.dataset.recipes);
            const container = document.getElementById('recipeRows');
            container.innerHTML = '';

            if (recipes.length > 0) {
                recipes.forEach(rec => {
                    // Handle if ingredient relation isn't eager loaded in JSON
                    const ingId = rec.ingredient_id || (rec.ingredient ? rec.ingredient.id : '');
                    addRecipeRow(ingId, rec.qty);
                });
            } else {
                addRecipeRow();
            }

            document.getElementById('recipeModal').classList.remove('hidden');
        });
    });
</script>
@endsection