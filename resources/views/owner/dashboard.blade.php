@extends('layouts.app', ['title' => 'Backoffice Owner - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
@php
    $grossProfit = $todayRevenue - $todayHpp;
    $grossMarginPct = $todayRevenue > 0 ? ($grossProfit / $todayRevenue) * 100 : 0;
@endphp

<div class="space-y-6">
    <!-- Header Ringkas Backoffice -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Backoffice Owner</h1>
            <p class="text-xs sm:text-sm text-stone-500">Kelola menu, resep HPP, stok bahan baku, serta akses QR meja pelanggan.</p>
        </div>
        <span class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200/80 text-amber-900 text-xs font-semibold">
            Paket {{ $tenant->plan?->code ?? 'BASIC' }}
        </span>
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
            <div class="text-xs text-stone-500 mt-1.5">Di bawah batas minimum</div>
        </div>
    </div>

    <!-- Manajemen Produk & Resep HPP -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-4 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-base text-stone-900 tracking-tight mb-3">Tambah Menu Baru</h2>
            <form method="POST" action="{{ route('owner.products.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Kategori</label>
                    <select name="category_id" required class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Nama Produk</label>
                    <input type="text" name="name" required placeholder="Es Kopi Aren Susu Oat"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Harga Dine In</label>
                        <input type="number" name="base_price" min="0" step="500" required class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Harga Takeaway</label>
                        <input type="number" name="takeaway_price" min="0" step="500" class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">HPP Awal (Opsional)</label>
                    <input type="number" name="hpp" min="0" step="100" value="0" class="w-full rounded-xl border border-stone-300 bg-stone-50/60 px-3 py-2.5 font-mono num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-gradient-to-r from-amber-700 to-amber-800 hover:from-amber-800 hover:to-amber-900 active:scale-[0.99] text-white font-bold shadow-sm transition">
                    Simpan Menu
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Daftar Menu &amp; Komposisi HPP</h2>
                <span class="text-xs font-mono text-stone-500">{{ $products->count() }} menu</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[640px]">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-2.5 pr-3">Produk</th>
                            <th class="py-2.5 px-3">Harga Jual</th>
                            <th class="py-2.5 px-3">HPP Resep</th>
                            <th class="py-2.5 px-3">Margin</th>
                            <th class="py-2.5 pl-3">Atur Resep Bahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($products as $product)
                            @php
                                $margin = $product->base_price > 0 ? (($product->base_price - $product->hpp) / $product->base_price) * 100 : 0;
                            @endphp
                            <tr class="hover:bg-stone-50/80 transition">
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-stone-900">{{ $product->name }}</div>
                                    <div class="text-xs text-stone-500">{{ $product->category->name ?? '-' }} &bull; <span class="font-mono">{{ $product->sku }}</span></div>
                                </td>
                                <td class="py-3 px-3 font-mono font-semibold num-tabular text-stone-900">Rp {{ number_format($product->base_price, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 font-mono text-amber-800 font-bold num-tabular">Rp {{ number_format($product->hpp, 0, ',', '.') }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold num-tabular {{ $margin >= 50 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ number_format($margin, 1) }}%
                                    </span>
                                </td>
                                <td class="py-3 pl-3">
                                    <form method="POST" action="{{ route('owner.products.recipes', $product) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <select name="recipes[0][ingredient_id]" class="rounded-xl border border-stone-300 bg-stone-50/60 px-2 py-1.5 text-xs max-w-[135px]">
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="recipes[0][qty]" step="0.1" min="0.1" placeholder="Qty" required
                                            class="w-16 rounded-xl border border-stone-300 bg-stone-50/60 px-2 py-1.5 text-xs font-mono num-tabular">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-stone-900 hover:bg-amber-800 text-white text-xs font-semibold transition">Set</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Stok Bahan Baku & QR Meja -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-base text-stone-900 tracking-tight mb-3">Inventaris Bahan Baku</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[580px]">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-2 pr-3">Bahan</th>
                            <th class="py-2 px-3">Stok Saat Ini</th>
                            <th class="py-2 px-3">Harga/Unit</th>
                            <th class="py-2 pl-3">Penyesuaian Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($ingredients as $ingredient)
                            @php $isLow = $ingredient->stock_qty <= $ingredient->min_stock; @endphp
                            <tr class="hover:bg-stone-50/80 transition">
                                <td class="py-2.5 pr-3 font-semibold text-stone-900">{{ $ingredient->name }}</td>
                                <td class="py-2.5 px-3 font-mono num-tabular {{ $isLow ? 'text-red-600 font-bold' : 'text-stone-700 font-medium' }}">
                                    {{ number_format($ingredient->stock_qty, 0, ',', '.') }} {{ $ingredient->unit }}
                                </td>
                                <td class="py-2.5 px-3 font-mono num-tabular text-xs text-stone-600">Rp {{ number_format($ingredient->cost_per_unit, 0, ',', '.') }}</td>
                                <td class="py-2.5 pl-3">
                                    <form method="POST" action="{{ route('owner.ingredients.stock', $ingredient) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <select name="type" class="rounded-xl border border-stone-300 bg-stone-50/60 px-2 py-1.5 text-xs">
                                            <option value="purchase">Stok Masuk</option>
                                            <option value="adjustment">Opname</option>
                                            <option value="waste">Waste</option>
                                        </select>
                                        <input type="number" name="qty_change" step="1" required placeholder="Jumlah"
                                            class="w-20 rounded-xl border border-stone-300 bg-stone-50/60 px-2 py-1.5 text-xs font-mono num-tabular">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold transition">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-base text-stone-900 tracking-tight mb-3">Meja &amp; Self-Order QR ({{ $tenant->plan?->code ?? 'BASIC' }})</h2>
            <div class="space-y-2.5">
                @foreach($tables as $table)
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-stone-200/80 bg-stone-50/40 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-stone-900 truncate">{{ $table->number }} - {{ $table->name }}</div>
                            <div class="text-stone-500 mt-0.5">Kapasitas <span class="font-mono">{{ $table->capacity }}</span> org &bull; {{ $table->zone }}</div>
                            @if(($tenant->plan?->code === 'ADVANCE') && $table->qrCode)
                                <a href="{{ route('qr.menu', $table->qrCode->token) }}" target="_blank" class="text-amber-700 font-semibold hover:underline mt-1 inline-block">
                                    Buka Link QR Meja &rarr;
                                </a>
                            @endif
                        </div>
                        @if($tenant->plan?->code === 'ADVANCE')
                            <form method="POST" action="{{ route('owner.tables.qr', $table) }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl bg-white hover:bg-stone-100 border border-stone-300 text-stone-800 font-semibold transition">
                                    Reset Token
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
