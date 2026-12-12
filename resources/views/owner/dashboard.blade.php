@extends('layouts.app', ['title' => 'Backoffice Owner - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
<div class="space-y-6">
    <!-- KPI Ringkasan Hari Ini -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Omzet Hari Ini</div>
            <div class="text-2xl font-bold text-stone-900 mt-1">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
            <div class="text-xs text-emerald-700 mt-1">{{ $todayOrderCount }} transaksi lunas</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Total HPP Hari Ini</div>
            <div class="text-2xl font-bold text-amber-800 mt-1">Rp {{ number_format($todayHpp, 0, ',', '.') }}</div>
            <div class="text-xs text-stone-500 mt-1">Berdasarkan resep bahan baku</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Estimasi Laba Kotor</div>
            @php $grossProfit = $todayRevenue - $todayHpp; @endphp
            <div class="text-2xl font-bold {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-700' }} mt-1">
                Rp {{ number_format($grossProfit, 0, ',', '.') }}
            </div>
            <div class="text-xs text-stone-500 mt-1">Margin kotor harian</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Peringatan Stok Menipis</div>
            <div class="text-2xl font-bold {{ $lowStockIngredients->isNotEmpty() ? 'text-red-600' : 'text-stone-900' }} mt-1">
                {{ $lowStockIngredients->count() }} Bahan
            </div>
            <div class="text-xs text-stone-500 mt-1">Di bawah batas minimum</div>
        </div>
    </div>

    <!-- Manajemen Produk & Resep HPP -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-4 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm h-fit">
            <h2 class="font-bold text-base text-stone-900 mb-3">Tambah Menu Baru</h2>
            <form method="POST" action="{{ route('owner.products.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Kategori</label>
                    <select name="category_id" required class="w-full rounded-xl border border-stone-300 px-3 py-2">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Nama Produk</label>
                    <input type="text" name="name" required placeholder="Es Kopi Aren Susu Oat"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Harga Dine In</label>
                        <input type="number" name="base_price" min="0" step="500" required class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Harga Takeaway</label>
                        <input type="number" name="takeaway_price" min="0" step="500" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">HPP Awal (Opsional)</label>
                    <input type="number" name="hpp" min="0" step="100" value="0" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-semibold">
                    Simpan Menu
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <h2 class="font-bold text-base text-stone-900 mb-3">Daftar Menu & Komposisi HPP</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-stone-500 border-b border-stone-200">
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
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-semibold text-stone-900">{{ $product->name }}</div>
                                    <div class="text-xs text-stone-500">{{ $product->category->name ?? '-' }} &bull; {{ $product->sku }}</div>
                                </td>
                                <td class="py-3 px-3 font-medium">Rp {{ number_format($product->base_price, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-amber-800 font-semibold">Rp {{ number_format($product->hpp, 0, ',', '.') }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $margin >= 50 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ number_format($margin, 1) }}%
                                    </span>
                                </td>
                                <td class="py-3 pl-3">
                                    <form method="POST" action="{{ route('owner.products.recipes', $product) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <select name="recipes[0][ingredient_id]" class="rounded-lg border border-stone-300 px-2 py-1 text-xs max-w-[130px]">
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="recipes[0][qty]" step="0.1" min="0.1" placeholder="Qty" required
                                            class="w-16 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-stone-800 text-white text-xs font-semibold">Set</button>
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
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <h2 class="font-bold text-base text-stone-900 mb-3">Inventaris Bahan Baku</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-2 pr-3">Bahan</th>
                            <th class="py-2 px-3">Stok Saat Ini</th>
                            <th class="py-2 px-3">Harga/Unit</th>
                            <th class="py-2 pl-3">Penyesuaian Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($ingredients as $ingredient)
                            <tr>
                                <td class="py-2.5 pr-3 font-medium text-stone-900">{{ $ingredient->name }}</td>
                                <td class="py-2.5 px-3 {{ $ingredient->stock_qty <= $ingredient->min_stock ? 'text-red-600 font-bold' : 'text-stone-700' }}">
                                    {{ number_format($ingredient->stock_qty, 0, ',', '.') }} {{ $ingredient->unit }}
                                </td>
                                <td class="py-2.5 px-3 text-xs text-stone-600">Rp {{ number_format($ingredient->cost_per_unit, 0, ',', '.') }}</td>
                                <td class="py-2.5 pl-3">
                                    <form method="POST" action="{{ route('owner.ingredients.stock', $ingredient) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <select name="type" class="rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                            <option value="purchase">Stok Masuk</option>
                                            <option value="adjustment">Opname</option>
                                            <option value="waste">Waste</option>
                                        </select>
                                        <input type="number" name="qty_change" step="1" required placeholder="Jumlah"
                                            class="w-20 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-800 text-white text-xs font-semibold">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <h2 class="font-bold text-base text-stone-900 mb-3">Meja & Self-Order QR ({{ $tenant->plan?->code ?? 'BASIC' }})</h2>
            <div class="space-y-2.5">
                @foreach($tables as $table)
                    <div class="flex items-center justify-between p-3 rounded-xl border border-stone-200 text-xs">
                        <div>
                            <div class="font-bold text-stone-900">{{ $table->number }} - {{ $table->name }}</div>
                            <div class="text-stone-500">Kapasitas {{ $table->capacity }} org &bull; {{ $table->zone }}</div>
                            @if(($tenant->plan?->code === 'ADVANCE') && $table->qrCode)
                                <a href="{{ route('qr.menu', $table->qrCode->token) }}" target="_blank" class="text-amber-700 font-semibold hover:underline mt-0.5 inline-block">
                                    Buka Link QR Meja &rarr;
                                </a>
                            @endif
                        </div>
                        @if($tenant->plan?->code === 'ADVANCE')
                            <form method="POST" action="{{ route('owner.tables.qr', $table) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-800 font-semibold">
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
