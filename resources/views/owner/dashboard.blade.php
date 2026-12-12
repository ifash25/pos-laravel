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

    <!-- Manajemen Produk & Resep HPP -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <div class="xl:col-span-4 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-base text-stone-900 tracking-tight mb-1">Tambah Menu Baru</h2>
            <p class="text-xs text-stone-500 mb-3">Tambahkan item menu baru ke katalog POS.</p>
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
                    <input type="text" name="name" required placeholder="Contoh: Es Kopi Aren Susu Oat"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Harga Dine In</label>
                        <input type="number" name="base_price" min="0" step="500" required placeholder="24000"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Harga Takeaway</label>
                        <input type="number" name="takeaway_price" min="0" step="500" placeholder="25000"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">HPP Awal (Opsional)</label>
                    <input type="number" name="hpp" min="0" step="100" value="0"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Foto Menu (Opsional)</label>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200 transition">
                    <p class="text-[11px] text-stone-500 mt-1">Maks 2MB. Format: JPG, PNG, WEBP.</p>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-xs transition">
                    Simpan Menu
                </button>
            </form>
        </div>

        <div class="xl:col-span-8 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Daftar Menu &amp; Komposisi HPP</h2>
                    <p class="text-xs text-stone-500">Pantau margin kotor per menu dan hitung ulang HPP dari harga bahan terbaru.</p>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('owner.hpp.recalculate') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 border border-amber-300 text-amber-950 text-xs font-bold transition">
                            Hitung Ulang Semua HPP
                        </button>
                    </form>
                    <span class="text-xs font-mono px-2.5 py-1.5 rounded-xl bg-stone-100 text-stone-600">{{ $products->count() }} menu</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[700px]">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-2.5 pr-3">Produk &amp; Resep</th>
                            <th class="py-2.5 px-3">Harga Jual</th>
                            <th class="py-2.5 px-3">HPP Resep</th>
                            <th class="py-2.5 px-3">Margin</th>
                            <th class="py-2.5 pl-3">Atur Bahan Resep</th>
                            <th class="py-2.5 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($products as $product)
                            @php
                                $margin = $product->base_price > 0 ? (($product->base_price - $product->hpp) / $product->base_price) * 100 : 0;
                            @endphp
                            <tr class="hover:bg-stone-50/80 transition align-top">
                                <td class="py-3 pr-3">
                                    <div class="flex items-start gap-3">
                                        @if($product->image)
                                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-12 h-12 rounded-xl object-cover border border-stone-200 shrink-0">
                                        @else
                                            <div class="w-12 h-12 rounded-xl bg-stone-100 border border-stone-200 flex items-center justify-center shrink-0 text-stone-400 text-xs">No Img</div>
                                        @endif
                                        <div>
                                            <div class="font-bold text-stone-900">{{ $product->name }}</div>
                                            <div class="text-xs text-stone-500">{{ $product->category->name ?? '-' }} &bull; <span class="font-mono">{{ $product->sku }}</span></div>
                                        </div>
                                    </div>
                                    @if($product->recipes->isNotEmpty())
                                        <div class="flex flex-wrap gap-1 mt-1.5">
                                            @foreach($product->recipes as $rec)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 text-[11px] font-mono">
                                                    {{ $rec->ingredient->name ?? 'Bahan' }}: {{ rtrim(rtrim(number_format((float) $rec->qty, 2, '.', ''), '0'), '.') }} {{ $rec->ingredient->unit ?? '' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 font-mono font-semibold num-tabular text-stone-900 whitespace-nowrap">
                                    Rp {{ number_format($product->base_price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 font-mono text-amber-800 font-bold num-tabular whitespace-nowrap">
                                    Rp {{ number_format($product->hpp, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-mono font-bold num-tabular {{ $margin >= 50 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ number_format($margin, 1) }}%
                                    </span>
                                </td>
                                <td class="py-3 pl-3">
                                    <form method="POST" action="{{ route('owner.products.recipes', $product) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <select name="recipes[0][ingredient_id]" class="rounded-xl border border-stone-300 bg-stone-50/70 px-2.5 py-1.5 text-xs min-w-[165px]">
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="recipes[0][qty]" step="0.01" min="0.01" placeholder="Qty" required
                                            class="w-20 rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-1.5 text-xs font-mono num-tabular">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-stone-900 hover:bg-amber-800 text-white text-xs font-semibold shrink-0 transition">Set</button>
                                    </form>
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <button type="button"
                                        class="edit-product-btn px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold transition"
                                        data-action="{{ route('owner.products.update', $product) }}"
                                        data-id="{{ $product->id }}"
                                        data-name="{{ $product->name }}"
                                        data-category-id="{{ $product->category_id }}"
                                        data-sku="{{ $product->sku }}"
                                        data-base-price="{{ (float) $product->base_price }}"
                                        data-takeaway-price="{{ (float) $product->takeaway_price }}"
                                        data-hpp="{{ (float) $product->hpp }}"
                                        data-image="{{ $product->image ? asset('storage/' . $product->image) : '' }}">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Inventaris Bahan Baku & Meja QR -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <div class="xl:col-span-8 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs space-y-4">
            <div>
                <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Inventaris &amp; Biaya Bahan Baku</h2>
                <p class="text-xs text-stone-500 mt-0.5">Tambah bahan baru, perbarui harga per satuan &amp; batas stok minimum, atau catat mutasi stok.</p>
            </div>

            <!-- Form Tambah Bahan Baku Baru -->
            <form method="POST" action="{{ route('owner.ingredients.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 p-3.5 rounded-2xl bg-stone-50 border border-stone-200/80 text-xs items-end">
                @csrf
                <div class="lg:col-span-4">
                    <label class="block text-[11px] font-semibold text-stone-600 mb-1">Nama Bahan</label>
                    <input type="text" name="name" required placeholder="Mis. Susu Oat"
                        class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-stone-600 mb-1">Satuan</label>
                    <input type="text" name="unit" required placeholder="ml / gr / pcs"
                        class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-stone-600 mb-1">Stok Awal</label>
                    <input type="number" name="stock_qty" min="0" step="0.01" required placeholder="0"
                        class="w-full rounded-xl border border-stone-300 bg-white px-2.5 py-2 font-mono num-tabular">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-stone-600 mb-1">Min. Stok</label>
                    <input type="number" name="min_stock" min="0" step="0.01" required placeholder="0"
                        class="w-full rounded-xl border border-stone-300 bg-white px-2.5 py-2 font-mono num-tabular">
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <div class="w-full">
                        <label class="block text-[11px] font-semibold text-stone-600 mb-1">Harga/Unit</label>
                        <input type="number" name="cost_per_unit" min="0" step="0.01" required placeholder="0"
                            class="w-full rounded-xl border border-stone-300 bg-white px-2.5 py-2 font-mono num-tabular">
                    </div>
                </div>
                <div class="sm:col-span-2 lg:col-span-12 flex justify-end">
                    <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-bold transition">
                        + Tambah Bahan Baku
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[760px]">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-2 pr-3">Bahan</th>
                            <th class="py-2 px-3">Stok Saat Ini</th>
                            <th class="py-2 px-3">Update Biaya &amp; Min Stok</th>
                            <th class="py-2 pl-3">Penyesuaian Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($ingredients as $ingredient)
                            @php $isLow = $ingredient->stock_qty <= $ingredient->min_stock; @endphp
                            <tr class="hover:bg-stone-50/80 transition align-top">
                                <td class="py-3 pr-3 whitespace-nowrap">
                                    <div class="font-semibold text-stone-900">{{ $ingredient->name }}</div>
                                    <div class="text-[11px] text-stone-500 font-mono">Min: {{ number_format($ingredient->min_stock, 0, ',', '.') }} {{ $ingredient->unit }}</div>
                                </td>
                                <td class="py-3 px-3 font-mono num-tabular whitespace-nowrap {{ $isLow ? 'text-red-600 font-bold' : 'text-stone-700 font-medium' }}">
                                    {{ number_format($ingredient->stock_qty, 0, ',', '.') }} {{ $ingredient->unit }}
                                </td>
                                <td class="py-3 px-3">
                                    <form method="POST" action="{{ route('owner.ingredients.update', $ingredient) }}" class="flex items-center gap-1.5 text-xs">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="name" value="{{ $ingredient->name }}">
                                        <input type="hidden" name="unit" value="{{ $ingredient->unit }}">
                                        <div class="flex flex-col">
                                            <span class="text-[10px] text-stone-400">Harga/{{ $ingredient->unit }}</span>
                                            <input type="number" name="cost_per_unit" min="0" step="0.01" value="{{ (float) $ingredient->cost_per_unit }}" required
                                                class="w-24 rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-1 font-mono num-tabular">
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="text-[10px] text-stone-400">Min Stok</span>
                                            <input type="number" name="min_stock" min="0" step="0.01" value="{{ (float) $ingredient->min_stock }}" required
                                                class="w-20 rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-1 font-mono num-tabular">
                                        </div>
                                        <label class="inline-flex items-center gap-1 text-[11px] text-stone-600 cursor-pointer pt-3.5" title="Hitung ulang HPP menu yang memakai bahan ini">
                                            <input type="checkbox" name="recalculate_hpp" value="1" checked class="rounded border-stone-300 text-amber-700">
                                            <span>HPP</span>
                                        </label>
                                        <button type="submit" class="mt-3.5 px-2.5 py-1.5 rounded-xl bg-stone-800 hover:bg-stone-900 text-white font-semibold shrink-0 transition">Update</button>
                                    </form>
                                </td>
                                <td class="py-3 pl-3">
                                    <form method="POST" action="{{ route('owner.ingredients.stock', $ingredient) }}" class="flex items-center gap-1.5 pt-3.5">
                                        @csrf
                                        <select name="type" class="rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-1.5 text-xs">
                                            <option value="purchase">Stok Masuk</option>
                                            <option value="adjustment">Opname</option>
                                            <option value="waste">Waste</option>
                                        </select>
                                        <input type="number" name="qty_change" step="0.01" required placeholder="Jumlah"
                                            class="w-20 rounded-xl border border-stone-300 bg-stone-50/70 px-2 py-1.5 text-xs font-mono num-tabular">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold shrink-0 transition">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="xl:col-span-4 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Meja &amp; Self-Order QR</h2>
                    <p class="text-xs text-stone-500">Paket aktif: <span class="font-semibold">{{ $planCode }}</span></p>
                </div>
            </div>
            <div class="space-y-2.5">
                @foreach($tables as $table)
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-stone-200/80 bg-stone-50/50 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-stone-900 truncate">{{ $table->number }} - {{ $table->name }}</div>
                            <div class="text-stone-500 mt-0.5">Kapasitas <span class="font-mono">{{ $table->capacity }}</span> org{{ $table->zone ? ' â€¢ ' . $table->zone : '' }}</div>
                            @if(($planCode === 'ADVANCE') && $table->qrCode)
                                <a href="{{ route('qr.menu', $table->qrCode->token) }}" target="_blank" class="text-amber-700 font-semibold hover:underline mt-1 inline-block">
                                    Buka Link QR Meja &rarr;
                                </a>
                            @endif
                        </div>
                        @if($planCode === 'ADVANCE')
                            <form method="POST" action="{{ route('owner.tables.qr', $table) }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl bg-white hover:bg-stone-100 border border-stone-300 text-stone-800 font-semibold transition">
                                    Reset Token
                                </button>
                            </form>
                        @else
                            <span class="px-2.5 py-1 rounded-lg bg-stone-100 text-stone-500 text-[11px] font-medium shrink-0">
                                QR: ADVANCE
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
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
                <label class="block text-xs font-semibold text-stone-700 mb-1">Ganti Foto Menu (Biarkan kosong jika tidak diganti)</label>
                <div id="currentImagePreview" class="hidden mb-2">
                    <img id="editImagePreview" src="" alt="Current" class="w-20 h-20 rounded-xl object-cover border border-stone-200">
                </div>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200 transition">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('editProductModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-sm transition">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('editProductForm');
        document.querySelectorAll('.edit-product-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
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
    })();
</script>
@endsection
