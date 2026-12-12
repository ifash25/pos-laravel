@extends('layouts.app', ['title' => 'Kasir POS - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
<style>
    @media print {
        body * {
            visibility: hidden !important;
        }
        #receiptPrintArea,
        #receiptPrintArea * {
            visibility: visible !important;
        }
        #receiptPrintArea {
            position: fixed;
            left: 0;
            top: 0;
            margin: 0;
            padding: 8px;
            box-shadow: none !important;
            border: none !important;
            background: #ffffff !important;
            color: #000000 !important;
        }
        #receiptPrintArea.paper-58 {
            width: 58mm !important;
            font-size: 10px !important;
        }
        #receiptPrintArea.paper-80 {
            width: 80mm !important;
            font-size: 11px !important;
        }
    }
</style>

@if(! $activeShift)
    <div class="max-w-md mx-auto bg-white rounded-3xl shadow-sm border border-stone-200/80 p-6 sm:p-8 mt-6 sm:mt-10">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-xs font-semibold mb-3">
            <span class="w-2 h-2 rounded-full bg-amber-600"></span>
            Shift Kasir Belum Aktif
        </div>
        <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight mb-1">Buka Shift Kasir</h2>
        <p class="text-sm text-stone-500 mb-6">Masukkan modal uang tunai awal di laci kasir sebelum memulai transaksi.</p>
        <form method="POST" action="{{ route('pos.shifts.open') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1.5">Modal Kas Awal (Rp)</label>
                <input type="number" name="opening_cash" min="0" step="1000" value="200000" required
                    class="w-full rounded-2xl border border-stone-300 bg-stone-50/60 px-4 py-3 text-lg font-mono font-bold num-tabular focus:bg-white focus:ring-2 focus:ring-amber-600 focus:border-amber-600 focus:outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1.5">Catatan Shift (Opsional)</label>
                <input type="text" name="notes" placeholder="Shift pagi / siang"
                    class="w-full rounded-2xl border border-stone-300 bg-stone-50/60 px-4 py-2.5 text-sm focus:bg-white focus:ring-2 focus:ring-amber-600 focus:border-amber-600 focus:outline-none transition">
            </div>
            <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-700 to-amber-800 hover:from-amber-800 hover:to-amber-900 active:scale-[0.99] text-white font-bold shadow-md shadow-amber-900/15 transition">
                Buka Shift Sekarang
            </button>
        </form>
    </div>
@else
    @php
        $shiftCashTotal = $shiftOrders->where('status', 'paid')->where('payment_method', 'cash')->sum('total');
        $shiftNonCashTotal = $shiftOrders->where('status', 'paid')->where('payment_method', '!=', 'cash')->sum('total');
    @endphp

    <!-- Status Shift & Ringkasan Omzet -->
    <div class="bg-white border border-stone-200/80 rounded-2xl px-4 py-3 mb-4 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs sm:text-sm">
            <div class="flex items-center gap-2 font-medium text-stone-800">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <span>Shift <strong>{{ $activeShift->opened_at->format('H:i') }}</strong></span>
                <span class="text-stone-300">&bull;</span>
                <span class="text-stone-600">Kas Awal: <strong class="font-mono num-tabular text-stone-900">Rp {{ number_format($activeShift->opening_cash, 0, ',', '.') }}</strong></span>
            </div>
            <div class="flex items-center gap-3 text-xs text-stone-600 bg-stone-100/90 px-2.5 py-1 rounded-xl">
                <span>Tunai: <strong id="shiftCashSummary" class="font-mono num-tabular text-emerald-700">Rp {{ number_format($shiftCashTotal, 0, ',', '.') }}</strong></span>
                <span class="text-stone-300">|</span>
                <span>Non-Tunai: <strong id="shiftNonCashSummary" class="font-mono num-tabular text-amber-800">Rp {{ number_format($shiftNonCashTotal, 0, ',', '.') }}</strong></span>
            </div>
        </div>
        <div class="flex items-center gap-2 self-end sm:self-auto">
            <a href="#shiftHistorySection" class="px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-semibold transition">
                Riwayat (<span id="shiftOrderCountBadge" class="font-mono num-tabular">{{ $shiftOrders->count() }}</span>)
            </a>
            <button type="button" onclick="document.getElementById('closeShiftModal').classList.remove('hidden')" class="px-3 py-1.5 rounded-xl bg-stone-900 hover:bg-red-700 text-white text-xs font-semibold transition">
                Tutup Shift
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Katalog Menu (Mobile-First Grid) -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs space-y-3">
                <div class="relative">
                    <input id="menuSearch" type="text" oninput="filterMenu()" placeholder="Cari nama minuman, kopi, atau pastry..."
                        class="w-full rounded-2xl border border-stone-200 bg-stone-50/70 px-4 py-2.5 text-sm focus:bg-white focus:ring-2 focus:ring-amber-600 focus:border-amber-600 focus:outline-none transition">
                </div>

                <div class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
                    <button type="button" onclick="selectCategory('all')" data-cat="all" class="cat-btn px-3.5 py-2 rounded-xl text-xs font-semibold bg-amber-800 text-white shadow-xs whitespace-nowrap transition">Semua</button>
                    @foreach($categories as $category)
                        <button type="button" onclick="selectCategory('{{ $category->id }}')" data-cat="{{ $category->id }}" class="cat-btn px-3.5 py-2 rounded-xl text-xs font-semibold bg-stone-100 text-stone-700 hover:bg-stone-200 whitespace-nowrap transition">
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="productGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($products as $product)
                    <div class="product-card group bg-white rounded-2xl border border-stone-200/80 hover:border-amber-400/80 p-3.5 flex flex-col justify-between shadow-xs hover:shadow-md transition-all duration-150"
                         data-category="{{ $product->category_id }}"
                         data-name="{{ strtolower($product->name) }}">
                        <div>
                            @if($product->image)
                                <div class="w-full h-32 rounded-xl overflow-hidden mb-2 bg-stone-100">
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                </div>
                            @endif
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200/60">{{ $product->category->name ?? 'Menu' }}</span>
                            <h3 class="font-bold text-stone-900 text-sm mt-1.5 leading-snug group-hover:text-amber-900 transition">{{ $product->name }}</h3>
                        <div class="text-sm font-mono font-bold num-tabular text-stone-800 mt-1">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                            @if($product->takeaway_price && (float) $product->takeaway_price !== (float) $product->base_price)
                                <span class="block text-[11px] font-sans font-medium text-amber-700">Takeaway: Rp {{ number_format($product->takeaway_price, 0, ',', '.') }}</span>
                            @endif
                        </div>
                        </div>

                        <div class="mt-3 space-y-1.5">
                            @if($product->variants->isNotEmpty())
                                @foreach($product->variants as $variant)
                                    <button type="button"
                                        data-product-id="{{ $product->id }}"
                                        data-variant-id="{{ $variant->id }}"
                                        data-name="{{ $product->name }} ({{ $variant->name }})"
                                        data-base-price="{{ (float) $product->base_price + (float) $variant->extra_price }}"
                                        data-takeaway-price="{{ (float) ($product->takeaway_price ?? $product->base_price) + (float) $variant->extra_price }}"
                                        onclick="addFromBtn(this)"
                                        class="w-full text-left px-2.5 py-2 rounded-xl bg-amber-50/90 hover:bg-amber-100 active:scale-[0.98] border border-amber-200/60 text-amber-950 text-xs font-semibold flex justify-between items-center gap-1 transition">
                                        <span class="truncate">+ {{ $variant->name }}</span>
                                        <span class="font-mono num-tabular shrink-0">Rp {{ number_format($product->base_price + $variant->extra_price, 0, ',', '.') }}</span>
                                    </button>
                                @endforeach
                            @else
                                <button type="button"
                                    data-product-id="{{ $product->id }}"
                                    data-variant-id=""
                                    data-name="{{ $product->name }}"
                                    data-base-price="{{ (float) $product->base_price }}"
                                    data-takeaway-price="{{ (float) ($product->takeaway_price ?? $product->base_price) }}"
                                    onclick="addFromBtn(this)"
                                    class="w-full py-2.5 rounded-xl bg-amber-800 hover:bg-amber-900 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition">
                                    + Tambah ke Pesanan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Panel Pesanan & Checkout -->
        <div id="orderPanel" class="lg:col-span-5 scroll-mt-20">
            <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-sm space-y-4 lg:sticky lg:top-20">
                <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                    <div>
                        <h2 class="font-extrabold text-base sm:text-lg text-stone-900 tracking-tight">Pesanan Aktif</h2>
                        <p class="text-[11px] text-stone-500">Atur tipe layanan, meja, dan metode bayar</p>
                    </div>
                    <button type="button" onclick="clearCart()" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 transition">Kosongkan</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <select id="orderType" onchange="renderCart()" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 font-medium focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                        <option value="dine_in">Dine In (Meja)</option>
                        <option value="takeaway">Takeaway</option>
                        <option value="online">Online Delivery</option>
                    </select>
                    <select id="tableId" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 font-medium focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                        <option value="">Pilih Meja (Opsional)</option>
                        @foreach($tables as $table)
                            <option value="{{ $table->id }}">{{ $table->number }} - {{ $table->name }} ({{ $table->zone }})</option>
                        @endforeach
                    </select>
                    <select id="memberId" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 font-medium focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                        <option value="">Non-Member</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->points }} pts)</option>
                        @endforeach
                    </select>
                    <input id="customerName" type="text" placeholder="Nama Pelanggan" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>

                <div id="cartItems" class="divide-y divide-stone-100 max-h-64 overflow-y-auto text-sm bg-stone-50/50 rounded-2xl px-3 border border-stone-100">
                    <p class="text-stone-400 text-center py-8 text-xs">Belum ada item dipilih. Ketuk menu di atas untuk memulai.</p>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <input id="promoCode" type="text" placeholder="Kode Promo (mis. SENJA10)" class="uppercase rounded-xl border border-stone-300 px-3 py-2.5 font-mono focus:ring-2 focus:ring-amber-600 focus:outline-none">
                    <select id="paymentMethod" onchange="updateChangePreview()" class="rounded-xl border border-stone-300 px-3 py-2.5 font-semibold focus:ring-2 focus:ring-amber-600 focus:outline-none">
                        <option value="cash">Tunai (Cash)</option>
                        <option value="qris">QRIS</option>
                        <option value="debit">Kartu Debit</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200/70 space-y-1.5 text-xs sm:text-sm">
                    <div class="flex justify-between text-stone-600"><span>Subtotal</span><span id="subtotalText" class="font-mono num-tabular font-semibold">Rp 0</span></div>
                    <div class="flex justify-between text-stone-600"><span>Pajak ({{ $tenant->tax_rate ?? 0 }}%)</span><span id="taxText" class="font-mono num-tabular font-semibold">Rp 0</span></div>
                    <div class="flex justify-between font-extrabold text-base sm:text-lg text-stone-900 pt-1.5 border-t border-stone-200/80"><span>Total Tagihan</span><span id="totalText" class="font-mono num-tabular text-amber-950">Rp 0</span></div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-semibold text-stone-700">Nominal Dibayar (Rp)</label>
                        <span class="text-xs text-stone-500">Kembali: <strong id="changePreviewText" class="font-mono num-tabular text-emerald-700">Rp 0</strong></span>
                    </div>
                    <input id="paidAmount" type="number" min="0" step="500" placeholder="0" oninput="updateChangePreview()"
                        class="w-full rounded-2xl border border-stone-300 px-3.5 py-2.5 text-base sm:text-lg font-mono font-bold num-tabular focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 focus:outline-none">
                    <div class="grid grid-cols-3 gap-1.5 mt-2">
                        <button type="button" onclick="setExactCash()" class="py-1.5 px-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-[11px] font-semibold transition">Uang Pas</button>
                        <button type="button" onclick="addCashAmount(50000)" class="py-1.5 px-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-[11px] font-mono font-semibold transition">+50rb</button>
                        <button type="button" onclick="addCashAmount(100000)" class="py-1.5 px-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-[11px] font-mono font-semibold transition">+100rb</button>
                    </div>
                </div>

                <button type="button" onclick="submitOrder()" id="checkoutBtn"
                    class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 active:scale-[0.99] text-white font-bold text-sm shadow-md shadow-emerald-900/15 transition">
                    Proses Pembayaran &amp; Kirim ke Bar
                </button>
            </div>
        </div>
    </div>

    <!-- Sticky Bottom Cart Bar untuk Perangkat Mobile -->
    <div id="mobileCartBar" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-stone-950/95 backdrop-blur text-white border-t border-amber-500/30 px-4 py-3 shadow-2xl transition-transform duration-200 translate-y-full">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] text-amber-300 font-medium"><span id="mobileCartCount" class="font-mono font-bold">0</span> item dipilih</div>
                <div id="mobileCartTotal" class="text-base font-mono font-extrabold num-tabular text-white">Rp 0</div>
            </div>
            <a href="#orderPanel" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition">
                Bayar Sekarang &rarr;
            </a>
        </div>
    </div>

    <!-- Daftar Riwayat Transaksi Shift Aktif -->
    <div id="shiftHistorySection" class="mt-8 bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-extrabold text-base sm:text-lg text-stone-900 tracking-tight">Riwayat Transaksi Shift Ini</h2>
                <p class="text-xs text-stone-500">Daftar pesanan yang tercatat sejak shift dibuka pukul {{ $activeShift->opened_at->format('H:i') }}.</p>
            </div>
            <div class="px-3 py-1 rounded-xl bg-stone-100 text-xs font-semibold text-stone-700">
                Total Transaksi: <strong id="shiftHistoryTotalCount" class="font-mono num-tabular text-stone-900">{{ $shiftOrders->count() }}</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left min-w-[640px]">
                <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                    <tr>
                        <th class="py-2.5 pr-3">No. Order</th>
                        <th class="py-2.5 px-3">Waktu</th>
                        <th class="py-2.5 px-3">Channel / Meja</th>
                        <th class="py-2.5 px-3">Item</th>
                        <th class="py-2.5 px-3">Metode</th>
                        <th class="py-2.5 px-3 text-right">Total</th>
                        <th class="py-2.5 pl-3 text-right">Struk</th>
                    </tr>
                </thead>
                <tbody id="shiftOrdersBody" class="divide-y divide-stone-100">
                    @forelse($shiftOrders as $order)
                        <tr class="hover:bg-stone-50/80 transition {{ $order->status === 'void' ? 'bg-red-50/20 opacity-80' : '' }}">
                            <td class="py-3 pr-3 font-mono font-semibold text-xs {{ $order->status === 'void' ? 'text-stone-400 line-through' : 'text-stone-900' }}">
                                {{ $order->order_number }}
                                @if($order->status === 'void')
                                    <span class="ml-1 inline-block px-1.5 py-0.5 rounded text-[10px] bg-red-100 text-red-700 font-bold uppercase tracking-wider no-underline" style="text-decoration: none !important;">Void</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 font-mono text-xs text-stone-600">{{ $order->created_at?->format('H:i') ?? '-' }}</td>
                            <td class="py-3 px-3 text-xs">
                                <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 font-semibold uppercase">{{ $order->channel }}</span>
                                @if($order->table_number)
                                    <span class="text-stone-600 ml-1 font-medium">Meja {{ $order->table_number }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-xs text-stone-700 {{ $order->status === 'void' ? 'line-through text-stone-400' : '' }}">
                                {{ $order->items->map(fn ($i) => $i->qty . 'x ' . $i->name_snapshot)->implode(', ') }}
                            </td>
                            <td class="py-3 px-3 text-xs uppercase font-bold text-stone-700">{{ $order->payment_method }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold num-tabular {{ $order->status === 'void' ? 'text-stone-400 line-through' : 'text-stone-900' }}">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" onclick="openReceiptById({{ $order->id }})"
                                        class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200/80 text-amber-900 text-xs font-semibold transition {{ $order->status === 'void' ? 'opacity-50 grayscale' : '' }}">
                                        Cetak Struk
                                    </button>
                                    @if($order->status === 'paid')
                                        <button type="button"
                                            class="void-btn px-2.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition"
                                            data-action="{{ route('pos.orders.void', $order) }}"
                                            data-order="{{ $order->order_number }}"
                                            data-total="Rp {{ number_format($order->total, 0, ',', '.') }}">
                                            Void
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="emptyShiftOrdersRow">
                            <td colspan="7" class="py-8 text-center text-stone-400 text-sm">Belum ada transaksi pada shift ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Void Transaksi (Kasir, shift aktif sendiri) -->
    <div id="voidModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-stone-200/80">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="font-bold text-lg text-stone-900">Void Transaksi</h3>
                    <p class="text-xs text-stone-500 mt-0.5">Stok &amp; poin member akan dikembalikan. Tindakan tercatat di audit.</p>
                </div>
                <button type="button" onclick="document.getElementById('voidModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
            </div>

            <div class="mb-4 p-3 rounded-2xl bg-red-50 border border-red-200/80 text-sm">
                <div class="font-mono font-bold text-stone-900" id="voidOrderNumber">-</div>
                <div class="text-stone-600">Total: <span class="font-mono font-semibold" id="voidOrderTotal">-</span></div>
            </div>

            <div id="voidErrorBox" class="hidden mb-3 rounded-xl bg-red-100 border border-red-300 px-3 py-2 text-xs text-red-800"></div>

            <form id="voidForm" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Alasan Void <span class="text-red-600">*</span></label>
                    <textarea id="voidReason" rows="2" required minlength="5" maxlength="255" placeholder="Mis. salah input, pelanggan batal"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-red-500 focus:outline-none"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">PIN Owner (6 digit) <span class="text-red-600">*</span></label>
                    <input id="voidOwnerPin" type="password" required inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="off" placeholder="Masukkan PIN owner"
                        class="w-full text-center tracking-[0.5em] font-mono text-lg rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 focus:bg-white focus:ring-2 focus:ring-red-500 focus:outline-none">
                    <p class="text-[11px] text-stone-500 mt-1">Void transaksi memerlukan persetujuan PIN owner.</p>
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="button" onclick="document.getElementById('voidModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                    <button type="submit" id="voidSubmitBtn" class="flex-1 py-2.5 rounded-2xl bg-red-600 hover:bg-red-700 text-white font-bold shadow-sm transition">Konfirmasi Void</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tutup Shift -->
    <div id="closeShiftModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-stone-200/80">
            <h3 class="font-bold text-lg text-stone-900 mb-3">Tutup Shift &amp; Rekonsiliasi Kas</h3>
            <form method="POST" action="{{ route('pos.shifts.close', $activeShift) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Total Uang Tunai Fisik di Laci (Rp)</label>
                    <input type="number" name="closing_cash" min="0" step="500" required class="w-full rounded-2xl border border-stone-300 px-3.5 py-2.5 font-mono font-bold num-tabular focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Catatan Penutupan</label>
                    <input type="text" name="notes" class="w-full rounded-2xl border border-stone-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-amber-600 focus:outline-none">
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="button" onclick="document.getElementById('closeShiftModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl border border-stone-300 text-sm font-semibold">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-red-700 hover:bg-red-800 text-white text-sm font-bold transition">Tutup Shift</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Struk Termal 58mm / 80mm -->
    <div id="receiptModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl border border-stone-200/80">
            <div class="flex items-center justify-between border-b border-stone-200 pb-3">
                <div>
                    <h3 class="font-bold text-base text-stone-900">Pratinjau Struk Termal</h3>
                    <p class="text-xs text-stone-500">Pilih ukuran kertas printer sebelum mencetak.</p>
                </div>
                <button type="button" onclick="closeReceiptModal()" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
            </div>

            <div class="flex items-center justify-between gap-2 bg-stone-100 p-1.5 rounded-2xl text-xs">
                <button type="button" id="btnPaper58" onclick="setPaperWidth('58')"
                    class="flex-1 py-2 rounded-xl font-semibold bg-amber-800 text-white shadow-xs transition">
                    Kertas 58mm
                </button>
                <button type="button" id="btnPaper80" onclick="setPaperWidth('80')"
                    class="flex-1 py-2 rounded-xl font-semibold text-stone-700 hover:bg-stone-200 transition">
                    Kertas 80mm
                </button>
            </div>

            <div class="bg-stone-100 p-4 rounded-2xl flex justify-center max-h-[58vh] overflow-y-auto">
                <div id="receiptPrintArea" class="paper-58 w-[240px] bg-white text-stone-900 font-mono text-[11px] leading-relaxed p-4 border border-stone-200 shadow-sm">
                    <div id="rcpVoidBanner" class="hidden text-center font-bold text-xs border border-stone-900 p-1 mb-2 uppercase">
                        *** VOID / DIBATALKAN ***
                    </div>
                    <div class="text-center border-b border-dashed border-stone-400 pb-2 mb-2">
                        <div class="font-bold text-sm uppercase">{{ $tenant->name ?? 'KopiPOS' }}</div>
                        @if($tenant->address)
                            <div class="text-[10px]">{{ $tenant->address }}</div>
                        @endif
                        @if($tenant->phone)
                            <div class="text-[10px]">Telp: {{ $tenant->phone }}</div>
                        @endif
                    </div>

                    <div class="text-[10px] space-y-0.5 border-b border-dashed border-stone-400 pb-2 mb-2">
                        <div class="flex justify-between"><span>No:</span><span id="rcpOrderNumber" class="font-bold">-</span></div>
                        <div class="flex justify-between"><span>Waktu:</span><span id="rcpDateTime">-</span></div>
                        <div class="flex justify-between"><span>Kasir:</span><span id="rcpCashier">{{ auth()->user()->name ?? '-' }}</span></div>
                        <div class="flex justify-between"><span>Tipe:</span><span id="rcpChannel">-</span></div>
                    </div>

                    <div id="rcpItemsList" class="space-y-1.5 border-b border-dashed border-stone-400 pb-2 mb-2"></div>

                    <div class="space-y-0.5 text-[10px] border-b border-dashed border-stone-400 pb-2 mb-2">
                        <div class="flex justify-between"><span>Subtotal</span><span id="rcpSubtotal">Rp 0</span></div>
                        <div id="rcpDiscountRow" class="hidden flex justify-between"><span>Diskon</span><span id="rcpDiscount">-Rp 0</span></div>
                        <div class="flex justify-between"><span>Pajak ({{ $tenant->tax_rate ?? 0 }}%)</span><span id="rcpTax">Rp 0</span></div>
                        <div class="flex justify-between font-bold text-xs pt-1"><span>TOTAL</span><span id="rcpTotal">Rp 0</span></div>
                    </div>

                    <div class="space-y-0.5 text-[10px] border-b border-dashed border-stone-400 pb-2 mb-2">
                        <div class="flex justify-between"><span>Bayar (<span id="rcpMethod" class="uppercase">CASH</span>)</span><span id="rcpPaid">Rp 0</span></div>
                        <div class="flex justify-between font-semibold"><span>Kembali</span><span id="rcpChange">Rp 0</span></div>
                    </div>

                    <div id="rcpNotesBox" class="hidden text-[10px] italic border-b border-dashed border-stone-400 pb-2 mb-2"></div>

                    <div class="text-center text-[10px] pt-1">
                        <div>{{ $tenant->receipt_footer ?? 'Terima kasih atas kunjungan Anda!' }}</div>
                        <div class="mt-0.5 text-[9px] text-stone-500">Powered by KopiPOS</div>
                    </div>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="button" onclick="closeReceiptModal()"
                    class="flex-1 py-2.5 rounded-2xl border border-stone-300 text-stone-700 text-sm font-semibold hover:bg-stone-50 transition">
                    Tutup
                </button>
                <button type="button" onclick="window.print()"
                    class="flex-1 py-2.5 rounded-2xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition">
                    Cetak Struk
                </button>
            </div>
        </div>
    </div>

    @php
        $serializedShiftOrders = $shiftOrders->map(function ($o) {
            return [
                'id' => $o->id,
                'status' => $o->status,
                'void_reason' => $o->void_reason,
                'order_number' => $o->order_number,
                'created_at' => $o->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
                'time_short' => $o->created_at?->format('H:i') ?? now()->format('H:i'),
                'channel' => $o->channel,
                'table_number' => $o->table_number,
                'subtotal' => (float) $o->subtotal,
                'discount' => (float) $o->discount,
                'tax' => (float) $o->tax,
                'total' => (float) $o->total,
                'payment_method' => $o->payment_method,
                'paid_amount' => (float) $o->paid_amount,
                'change_amount' => (float) $o->change_amount,
                'notes' => $o->notes,
                'cashier_name' => $o->cashier?->name ?? auth()->user()->name,
                'items' => $o->items->map(fn ($i) => [
                    'name_snapshot' => $i->name_snapshot,
                    'qty' => (int) $i->qty,
                    'price' => (float) $i->price,
                    'subtotal' => (float) $i->subtotal,
                    'note' => $i->note,
                ])->values(),
            ];
        })->keyBy('id');
    @endphp

    <script>
        const TAX_RATE = {{ (float) ($tenant->tax_rate ?? 0) }};
        const SERVICE_RATE = 0;
        let activeCategory = 'all';
        let cart = [];
        let currentTotal = 0;
        let shiftOrdersMap = @json($serializedShiftOrders);
        let shiftCashTotal = {{ (float) $shiftCashTotal }};
        let shiftNonCashTotal = {{ (float) $shiftNonCashTotal }};

        function formatRp(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function selectCategory(catId) {
            activeCategory = catId;
            document.querySelectorAll('.cat-btn').forEach(btn => {
                const active = btn.dataset.cat === catId;
                btn.className = active
                    ? 'cat-btn px-3.5 py-2 rounded-xl text-xs font-semibold bg-amber-800 text-white shadow-xs whitespace-nowrap transition'
                    : 'cat-btn px-3.5 py-2 rounded-xl text-xs font-semibold bg-stone-100 text-stone-700 hover:bg-stone-200 whitespace-nowrap transition';
            });
            filterMenu();
        }

        function filterMenu() {
            const q = document.getElementById('menuSearch').value.toLowerCase();
            document.querySelectorAll('.product-card').forEach(card => {
                const matchCat = activeCategory === 'all' || card.dataset.category === activeCategory;
                const matchName = card.dataset.name.includes(q);
                card.style.display = (matchCat && matchName) ? 'flex' : 'none';
            });
        }

        function addFromBtn(btn) {
            const productId = parseInt(btn.dataset.productId, 10);
            const variantId = btn.dataset.variantId ? parseInt(btn.dataset.variantId, 10) : null;
            const key = productId + '_' + (variantId ?? 'base');
            const found = cart.find(i => i.key === key);
            if (found) {
                found.qty += 1;
            } else {
                cart.push({
                    key: key,
                    product_id: productId,
                    variant_id: variantId,
                    name: btn.dataset.name,
                    base_price: parseFloat(btn.dataset.basePrice),
                    takeaway_price: parseFloat(btn.dataset.takeawayPrice),
                    qty: 1,
                    notes: ''
                });
            }
            renderCart();
        }

        function updateQty(key, delta) {
            const idx = cart.findIndex(i => i.key === key);
            if (idx === -1) return;
            cart[idx].qty += delta;
            if (cart[idx].qty <= 0) cart.splice(idx, 1);
            renderCart();
        }

        function clearCart() {
            cart = [];
            renderCart();
        }

        function updateChangePreview() {
            const paid = parseFloat(document.getElementById('paidAmount').value || 0);
            const el = document.getElementById('changePreviewText');
            if (paid < currentTotal && paid > 0) {
                el.className = 'font-mono num-tabular text-red-600';
                el.textContent = 'Kurang ' + formatRp(currentTotal - paid);
                return;
            }
            el.className = 'font-mono num-tabular text-emerald-700';
            el.textContent = formatRp(Math.max(0, paid - currentTotal));
        }

        function setExactCash() {
            document.getElementById('paidAmount').value = currentTotal;
            updateChangePreview();
        }

        function addCashAmount(amount) {
            const currentPaid = parseFloat(document.getElementById('paidAmount').value || 0);
            const base = currentPaid > 0 ? currentPaid : currentTotal;
            document.getElementById('paidAmount').value = base + amount;
            updateChangePreview();
        }

        function syncMobileCartBar(totalQty, totalAmount) {
            const bar = document.getElementById('mobileCartBar');
            if (!bar) return;
            document.getElementById('mobileCartCount').textContent = totalQty;
            document.getElementById('mobileCartTotal').textContent = formatRp(totalAmount);
            if (totalQty > 0) {
                bar.classList.remove('translate-y-full');
            } else {
                bar.classList.add('translate-y-full');
            }
        }

        function renderCart() {
            const container = document.getElementById('cartItems');
            const orderType = document.getElementById('orderType').value;
            if (cart.length === 0) {
                currentTotal = 0;
                container.innerHTML = '<p class="text-stone-400 text-center py-8 text-xs">Belum ada item dipilih. Ketuk menu di atas untuk memulai.</p>';
                document.getElementById('subtotalText').textContent = 'Rp 0';
                document.getElementById('taxText').textContent = 'Rp 0';
                document.getElementById('totalText').textContent = 'Rp 0';
                document.getElementById('paidAmount').value = '';
                document.getElementById('changePreviewText').textContent = 'Rp 0';
                syncMobileCartBar(0, 0);
                return;
            }

            let subtotal = 0;
            let totalQty = 0;
            container.innerHTML = cart.map(item => {
                const price = orderType === 'takeaway' ? item.takeaway_price : item.base_price;
                const line = price * item.qty;
                subtotal += line;
                totalQty += item.qty;
                return '<div class="py-2.5 flex items-center justify-between gap-2">' +
                    '<div class="flex-1 min-w-0">' +
                        '<div class="font-semibold text-stone-900 truncate">' + item.name + '</div>' +
                        '<div class="text-xs font-mono num-tabular text-stone-500">' + formatRp(price) + ' x ' + item.qty + '</div>' +
                    '</div>' +
                    '<div class="flex items-center gap-1.5 shrink-0">' +
                        '<button type="button" onclick="updateQty(\'' + item.key + '\', -1)" class="w-7 h-7 rounded-lg bg-stone-200 hover:bg-stone-300 font-bold transition">-</button>' +
                        '<span class="w-5 text-center font-mono font-bold num-tabular">' + item.qty + '</span>' +
                        '<button type="button" onclick="updateQty(\'' + item.key + '\', 1)" class="w-7 h-7 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-950 font-bold transition">+</button>' +
                    '</div>' +
                    '<div class="w-20 text-right font-mono font-bold num-tabular text-stone-900 shrink-0">' + formatRp(line) + '</div>' +
                '</div>';
            }).join('');

            const taxAmount = Math.round(subtotal * ((TAX_RATE + SERVICE_RATE) / 100));
            const total = Math.round(subtotal + taxAmount);
            currentTotal = total;
            document.getElementById('subtotalText').textContent = formatRp(subtotal);
            document.getElementById('taxText').textContent = formatRp(taxAmount);
            document.getElementById('totalText').textContent = formatRp(total);
            document.getElementById('paidAmount').value = total;
            updateChangePreview();
            syncMobileCartBar(totalQty, total);
        }

        function setPaperWidth(size) {
            const area = document.getElementById('receiptPrintArea');
            const btn58 = document.getElementById('btnPaper58');
            const btn80 = document.getElementById('btnPaper80');

            if (size === '80') {
                area.classList.remove('paper-58', 'w-[240px]');
                area.classList.add('paper-80', 'w-[320px]');
                btn80.className = 'flex-1 py-2 rounded-xl font-semibold bg-amber-800 text-white shadow-xs transition';
                btn58.className = 'flex-1 py-2 rounded-xl font-semibold text-stone-700 hover:bg-stone-200 transition';
            } else {
                area.classList.remove('paper-80', 'w-[320px]');
                area.classList.add('paper-58', 'w-[240px]');
                btn58.className = 'flex-1 py-2 rounded-xl font-semibold bg-amber-800 text-white shadow-xs transition';
                btn80.className = 'flex-1 py-2 rounded-xl font-semibold text-stone-700 hover:bg-stone-200 transition';
            }
        }

        function openReceiptModal(order) {
            const voidBanner = document.getElementById('rcpVoidBanner');
            if (order.status === 'void') {
                voidBanner.classList.remove('hidden');
                if (order.void_reason) {
                    voidBanner.textContent = '*** VOID: ' + order.void_reason + ' ***';
                } else {
                    voidBanner.textContent = '*** VOID / DIBATALKAN ***';
                }
            } else {
                voidBanner.classList.add('hidden');
            }
            document.getElementById('rcpOrderNumber').textContent = order.order_number;
            document.getElementById('rcpDateTime').textContent = order.created_at;
            document.getElementById('rcpCashier').textContent = order.cashier_name || '{{ auth()->user()->name ?? '-' }}';
            document.getElementById('rcpChannel').textContent = (order.channel || 'dine_in').toUpperCase() + (order.table_number ? ' / Meja ' + order.table_number : '');

            const itemsHtml = (order.items || []).map(item => {
                return '<div>' +
                    '<div class="font-semibold">' + item.name_snapshot + '</div>' +
                    '<div class="flex justify-between text-[10px]">' +
                        '<span>' + item.qty + ' x ' + formatRp(item.price) + '</span>' +
                        '<span>' + formatRp(item.subtotal) + '</span>' +
                    '</div>' +
                '</div>';
            }).join('');
            document.getElementById('rcpItemsList').innerHTML = itemsHtml;

            document.getElementById('rcpSubtotal').textContent = formatRp(order.subtotal);
            if (parseFloat(order.discount || 0) > 0) {
                document.getElementById('rcpDiscountRow').classList.remove('hidden');
                document.getElementById('rcpDiscount').textContent = '-' + formatRp(order.discount);
            } else {
                document.getElementById('rcpDiscountRow').classList.add('hidden');
            }
            document.getElementById('rcpTax').textContent = formatRp(order.tax);
            document.getElementById('rcpTotal').textContent = formatRp(order.total);
            document.getElementById('rcpMethod').textContent = order.payment_method || 'CASH';
            document.getElementById('rcpPaid').textContent = formatRp(order.paid_amount);
            document.getElementById('rcpChange').textContent = formatRp(order.change_amount);

            const notesBox = document.getElementById('rcpNotesBox');
            if (order.notes) {
                notesBox.textContent = order.notes;
                notesBox.classList.remove('hidden');
            } else {
                notesBox.classList.add('hidden');
            }

            document.getElementById('receiptModal').classList.remove('hidden');
        }

        function openReceiptById(orderId) {
            const order = shiftOrdersMap[orderId];
            if (order) openReceiptModal(order);
        }

        function closeReceiptModal() {
            document.getElementById('receiptModal').classList.add('hidden');
        }

        function appendOrderToHistory(normalized) {
            shiftOrdersMap[normalized.id] = normalized;
            const emptyRow = document.getElementById('emptyShiftOrdersRow');
            if (emptyRow) emptyRow.remove();

            const tbody = document.getElementById('shiftOrdersBody');
            const itemSummary = normalized.items.map(i => i.qty + 'x ' + i.name_snapshot).join(', ');
            const tableTag = normalized.table_number ? '<span class="text-stone-600 ml-1 font-medium">Meja ' + normalized.table_number + '</span>' : '';

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-stone-50/80 bg-emerald-50/50 transition';
            tr.innerHTML = '<td class="py-3 pr-3 font-mono font-semibold text-xs text-stone-900">' + normalized.order_number + '</td>' +
                '<td class="py-3 px-3 font-mono text-xs text-stone-600">' + normalized.time_short + '</td>' +
                '<td class="py-3 px-3 text-xs"><span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 font-semibold uppercase">' + normalized.channel + '</span>' + tableTag + '</td>' +
                '<td class="py-3 px-3 text-xs text-stone-700">' + itemSummary + '</td>' +
                '<td class="py-3 px-3 text-xs uppercase font-bold text-stone-700">' + normalized.payment_method + '</td>' +
                '<td class="py-3 px-3 text-right font-mono font-bold num-tabular text-stone-900">' + formatRp(normalized.total) + '</td>' +
                '<td class="py-3 pl-3 text-right"><button type="button" onclick="openReceiptById(' + normalized.id + ')" class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200/80 text-amber-900 text-xs font-semibold transition">Cetak Struk</button></td>';
            tbody.prepend(tr);

            const count = Object.keys(shiftOrdersMap).length;
            document.getElementById('shiftOrderCountBadge').textContent = count;
            document.getElementById('shiftHistoryTotalCount').textContent = count;

            if (normalized.payment_method === 'cash') {
                shiftCashTotal += normalized.total;
                document.getElementById('shiftCashSummary').textContent = formatRp(shiftCashTotal);
            } else {
                shiftNonCashTotal += normalized.total;
                document.getElementById('shiftNonCashSummary').textContent = formatRp(shiftNonCashTotal);
            }
        }

        let voidActionUrl = null;

        document.querySelectorAll('.void-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                voidActionUrl = btn.dataset.action;
                document.getElementById('voidOrderNumber').textContent = btn.dataset.order;
                document.getElementById('voidOrderTotal').textContent = btn.dataset.total;
                document.getElementById('voidForm').reset();
                document.getElementById('voidErrorBox').classList.add('hidden');
                document.getElementById('voidModal').classList.remove('hidden');
            });
        });

        document.getElementById('voidForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!voidActionUrl) return;

            const errBox = document.getElementById('voidErrorBox');
            const btn = document.getElementById('voidSubmitBtn');
            errBox.classList.add('hidden');
            btn.disabled = true;

            try {
                const res = await fetch(voidActionUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        reason: document.getElementById('voidReason').value,
                        owner_pin: document.getElementById('voidOwnerPin').value
                    })
                });
                const data = await res.json();

                if (!res.ok) {
                    errBox.textContent = data.message || 'Void gagal diproses.';
                    errBox.classList.remove('hidden');
                    return;
                }

                document.getElementById('voidModal').classList.add('hidden');
                alert(data.message);
                window.location.reload();
            } catch (err) {
                errBox.textContent = 'Terjadi kesalahan jaringan. Coba lagi.';
                errBox.classList.remove('hidden');
            } finally {
                btn.disabled = false;
            }
        });

        async function submitOrder() {
            if (cart.length === 0) return alert('Keranjang masih kosong.');
            const btn = document.getElementById('checkoutBtn');
            btn.disabled = true;

            try {
                const res = await fetch('{{ route('pos.orders.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        order_type: document.getElementById('orderType').value,
                        table_id: document.getElementById('tableId').value || null,
                        member_id: document.getElementById('memberId').value || null,
                        customer_name: document.getElementById('customerName').value || null,
                        promo_code: document.getElementById('promoCode').value || null,
                        payment_method: document.getElementById('paymentMethod').value,
                        paid_amount: parseFloat(document.getElementById('paidAmount').value || 0),
                        items: cart.map(i => ({
                            product_id: i.product_id,
                            variant_id: i.variant_id,
                            qty: i.qty,
                            notes: i.notes
                        }))
                    })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal memproses transaksi.');

                const now = new Date();
                const pad = n => String(n).padStart(2, '0');
                const normalized = {
                    id: data.order.id,
                    order_number: data.order.order_number,
                    created_at: pad(now.getDate()) + '/' + pad(now.getMonth() + 1) + '/' + now.getFullYear() + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()),
                    time_short: pad(now.getHours()) + ':' + pad(now.getMinutes()),
                    channel: data.order.channel,
                    table_number: data.order.table_number,
                    subtotal: parseFloat(data.order.subtotal),
                    discount: parseFloat(data.order.discount || 0),
                    tax: parseFloat(data.order.tax || 0),
                    total: parseFloat(data.order.total),
                    payment_method: data.order.payment_method,
                    paid_amount: parseFloat(data.order.paid_amount),
                    change_amount: parseFloat(data.order.change_amount),
                    notes: data.order.notes,
                    cashier_name: data.order.cashier ? data.order.cashier.name : '{{ auth()->user()->name ?? '-' }}',
                    items: (data.order.items || []).map(i => ({
                        name_snapshot: i.name_snapshot,
                        qty: parseInt(i.qty, 10),
                        price: parseFloat(i.price),
                        subtotal: parseFloat(i.subtotal),
                        note: i.note
                    }))
                };

                appendOrderToHistory(normalized);
                clearCart();
                document.getElementById('customerName').value = '';
                document.getElementById('promoCode').value = '';
                openReceiptModal(normalized);
            } catch (e) {
                alert(e.message);
            } finally {
                btn.disabled = false;
            }
        }
    </script>
@endif
@endsection
