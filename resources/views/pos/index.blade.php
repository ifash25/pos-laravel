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
    <div class="max-w-md mx-auto bg-white rounded-2xl shadow-sm border border-stone-200 p-6 mt-8">
        <h2 class="text-xl font-bold text-stone-900 mb-1">Buka Shift Kasir</h2>
        <p class="text-sm text-stone-500 mb-5">Masukkan modal uang tunai awal di laci kasir sebelum memulai transaksi.</p>
        <form method="POST" action="{{ route('pos.shifts.open') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Modal Kas Awal (Rp)</label>
                <input type="number" name="opening_cash" min="0" step="1000" value="200000" required
                    class="w-full rounded-xl border border-stone-300 px-4 py-2.5 text-base font-semibold focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Catatan Shift (Opsional)</label>
                <input type="text" name="notes" placeholder="Shift pagi / siang"
                    class="w-full rounded-xl border border-stone-300 px-4 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-semibold">
                Buka Shift Sekarang
            </button>
        </form>
    </div>
@else
    @php
        $shiftCashTotal = $shiftOrders->where('status', 'paid')->where('payment_method', 'cash')->sum('total');
        $shiftNonCashTotal = $shiftOrders->where('status', 'paid')->where('payment_method', '!=', 'cash')->sum('total');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 bg-white border border-stone-200 rounded-xl px-4 py-2.5 mb-4 text-sm">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
            <div>
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                Shift Aktif sejak <strong>{{ $activeShift->opened_at->format('H:i') }}</strong> &bull; Modal Awal: <strong>Rp {{ number_format($activeShift->opening_cash, 0, ',', '.') }}</strong>
            </div>
            <div class="text-xs text-stone-500">
                Tunai: <strong id="shiftCashSummary" class="text-stone-800">Rp {{ number_format($shiftCashTotal, 0, ',', '.') }}</strong> &bull;
                Non-Tunai: <strong id="shiftNonCashSummary" class="text-stone-800">Rp {{ number_format($shiftNonCashTotal, 0, ',', '.') }}</strong>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="#shiftHistorySection" class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-semibold">
                Riwayat (<span id="shiftOrderCountBadge">{{ $shiftOrders->count() }}</span>)
            </a>
            <button type="button" onclick="document.getElementById('closeShiftModal').classList.remove('hidden')" class="px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-stone-900 text-white text-xs font-semibold">
                Tutup Shift Kasir
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white p-4 rounded-2xl border border-stone-200 space-y-3">
                <input id="menuSearch" type="text" oninput="filterMenu()" placeholder="Cari nama minuman, kopi, atau pastry..."
                    class="w-full rounded-xl border border-stone-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-600 focus:outline-none">

                <div class="flex gap-2 overflow-x-auto pb-1">
                    <button type="button" onclick="selectCategory('all')" data-cat="all" class="cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-800 text-white">Semua</button>
                    @foreach($categories as $category)
                        <button type="button" onclick="selectCategory('{{ $category->id }}')" data-cat="{{ $category->id }}" class="cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-100 text-stone-700 hover:bg-stone-200 whitespace-nowrap">
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="productGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($products as $product)
                    <div class="product-card bg-white rounded-2xl border border-stone-200 p-3.5 flex flex-col justify-between shadow-sm"
                         data-category="{{ $product->category_id }}"
                         data-name="{{ strtolower($product->name) }}">
                        <div>
                            <span class="text-[11px] font-medium text-amber-700">{{ $product->category->name ?? 'Menu' }}</span>
                            <h3 class="font-bold text-stone-900 text-sm mt-0.5 leading-snug">{{ $product->name }}</h3>
                            <div class="text-sm font-semibold text-stone-700 mt-1">
                                Rp {{ number_format($product->base_price, 0, ',', '.') }}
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
                                        class="w-full text-left px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-medium flex justify-between items-center">
                                        <span>+ {{ $variant->name }}</span>
                                        <span>Rp {{ number_format($product->base_price + $variant->extra_price, 0, ',', '.') }}</span>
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
                                    class="w-full py-2 rounded-xl bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold">
                                    + Tambah
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm space-y-4 sticky top-20">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-lg text-stone-900">Pesanan Aktif</h2>
                    <button type="button" onclick="clearCart()" class="text-xs text-red-600 hover:underline">Kosongkan</button>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <select id="orderType" onchange="renderCart()" class="rounded-xl border border-stone-300 px-3 py-2">
                        <option value="dine_in">Dine In (Meja)</option>
                        <option value="takeaway">Takeaway</option>
                        <option value="online">Online Delivery</option>
                    </select>
                    <select id="tableId" class="rounded-xl border border-stone-300 px-3 py-2">
                        <option value="">Pilih Meja (Opsional)</option>
                        @foreach($tables as $table)
                            <option value="{{ $table->id }}">{{ $table->number }} - {{ $table->name }} ({{ $table->zone }})</option>
                        @endforeach
                    </select>
                    <select id="memberId" class="rounded-xl border border-stone-300 px-3 py-2">
                        <option value="">Non-Member</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->points }} pts)</option>
                        @endforeach
                    </select>
                    <input id="customerName" type="text" placeholder="Nama Pelanggan" class="rounded-xl border border-stone-300 px-3 py-2">
                </div>

                <div id="cartItems" class="divide-y divide-stone-100 max-h-64 overflow-y-auto text-sm">
                    <p class="text-stone-400 text-center py-8">Belum ada item dipilih.</p>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <input id="promoCode" type="text" placeholder="Kode Promo (mis. SENJA10)" class="uppercase rounded-xl border border-stone-300 px-3 py-2">
                    <select id="paymentMethod" class="rounded-xl border border-stone-300 px-3 py-2">
                        <option value="cash">Tunai (Cash)</option>
                        <option value="qris">QRIS</option>
                        <option value="debit">Kartu Debit</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div class="border-t border-stone-200 pt-3 space-y-1 text-sm">
                    <div class="flex justify-between text-stone-600"><span>Subtotal</span><span id="subtotalText">Rp 0</span></div>
                    <div class="flex justify-between text-stone-600"><span>Pajak ({{ $tenant->tax_rate ?? 0 }}%)</span><span id="taxText">Rp 0</span></div>
                    <div class="flex justify-between font-bold text-base text-stone-900 pt-1"><span>Total Tagihan</span><span id="totalText">Rp 0</span></div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Nominal Dibayar (Rp)</label>
                    <input id="paidAmount" type="number" min="0" step="500" placeholder="0"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2 text-base font-bold">
                </div>

                <button type="button" onclick="submitOrder()" id="checkoutBtn"
                    class="w-full py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold transition">
                    Proses Pembayaran & Kirim ke Bar
                </button>
            </div>
        </div>
    </div>

    <!-- Daftar Riwayat Transaksi Shift Aktif -->
    <div id="shiftHistorySection" class="mt-8 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-bold text-base text-stone-900">Riwayat Transaksi Shift Ini</h2>
                <p class="text-xs text-stone-500">Daftar pesanan yang tercatat sejak shift dibuka pukul {{ $activeShift->opened_at->format('H:i') }}.</p>
            </div>
            <div class="text-xs text-stone-600">
                Total Transaksi: <strong id="shiftHistoryTotalCount">{{ $shiftOrders->count() }}</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-stone-500 border-b border-stone-200">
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
                        <tr class="hover:bg-stone-50">
                            <td class="py-3 pr-3 font-semibold text-stone-900">{{ $order->order_number }}</td>
                            <td class="py-3 px-3 text-xs text-stone-600">{{ $order->created_at?->format('H:i') ?? '-' }}</td>
                            <td class="py-3 px-3 text-xs">
                                <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700 font-medium uppercase">{{ $order->channel }}</span>
                                @if($order->table_number)
                                    <span class="text-stone-600 ml-1">Meja {{ $order->table_number }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-xs text-stone-700">
                                {{ $order->items->map(fn ($i) => $i->qty . 'x ' . $i->name_snapshot)->implode(', ') }}
                            </td>
                            <td class="py-3 px-3 text-xs uppercase font-semibold text-stone-700">{{ $order->payment_method }}</td>
                            <td class="py-3 px-3 text-right font-bold text-stone-900">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">
                                <button type="button" onclick="openReceiptById({{ $order->id }})"
                                    class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-xs font-semibold">
                                    Cetak Struk
                                </button>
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

    <!-- Modal Tutup Shift -->
    <div id="closeShiftModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6">
            <h3 class="font-bold text-lg mb-3">Tutup Shift & Rekonsiliasi Kas</h3>
            <form method="POST" action="{{ route('pos.shifts.close', $activeShift) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium mb-1">Total Uang Tunai Fisik di Laci (Rp)</label>
                    <input type="number" name="closing_cash" min="0" step="500" required class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Catatan Penutupan</label>
                    <input type="text" name="notes" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="document.getElementById('closeShiftModal').classList.add('hidden')" class="flex-1 py-2 rounded-xl border border-stone-300">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-xl bg-red-700 text-white font-semibold">Tutup Shift</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Struk Termal 58mm / 80mm -->
    <div id="receiptModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-4 shadow-xl">
            <div class="flex items-center justify-between border-b border-stone-200 pb-3">
                <div>
                    <h3 class="font-bold text-base text-stone-900">Pratinjau Struk Termal</h3>
                    <p class="text-xs text-stone-500">Pilih ukuran kertas printer sebelum mencetak.</p>
                </div>
                <button type="button" onclick="closeReceiptModal()" class="text-stone-400 hover:text-stone-700 text-xl leading-none">&times;</button>
            </div>

            <div class="flex items-center justify-between gap-2 bg-stone-100 p-1.5 rounded-xl text-xs">
                <button type="button" id="btnPaper58" onclick="setPaperWidth('58')"
                    class="flex-1 py-1.5 rounded-lg font-semibold bg-amber-800 text-white transition">
                    Kertas 58mm
                </button>
                <button type="button" id="btnPaper80" onclick="setPaperWidth('80')"
                    class="flex-1 py-1.5 rounded-lg font-semibold text-stone-700 hover:bg-stone-200 transition">
                    Kertas 80mm
                </button>
            </div>

            <div class="bg-stone-100 p-4 rounded-xl flex justify-center max-h-[60vh] overflow-y-auto">
                <div id="receiptPrintArea" class="paper-58 w-[240px] bg-white text-stone-900 font-mono text-[11px] leading-relaxed p-4 border border-stone-200 shadow-sm">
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
                    class="flex-1 py-2.5 rounded-xl border border-stone-300 text-stone-700 text-sm font-semibold">
                    Tutup
                </button>
                <button type="button" onclick="window.print()"
                    class="flex-1 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold">
                    Cetak Struk
                </button>
            </div>
        </div>
    </div>

    @php
        $serializedShiftOrders = $shiftOrders->map(function ($o) {
            return [
                'id' => $o->id,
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
                    ? 'cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-800 text-white'
                    : 'cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-100 text-stone-700 hover:bg-stone-200 whitespace-nowrap';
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

        function renderCart() {
            const container = document.getElementById('cartItems');
            const orderType = document.getElementById('orderType').value;
            if (cart.length === 0) {
                container.innerHTML = '<p class="text-stone-400 text-center py-8">Belum ada item dipilih.</p>';
                document.getElementById('subtotalText').textContent = 'Rp 0';
                document.getElementById('taxText').textContent = 'Rp 0';
                document.getElementById('totalText').textContent = 'Rp 0';
                document.getElementById('paidAmount').value = '';
                return;
            }

            let subtotal = 0;
            container.innerHTML = cart.map(item => {
                const price = orderType === 'takeaway' ? item.takeaway_price : item.base_price;
                const line = price * item.qty;
                subtotal += line;
                return '<div class="py-2.5 flex items-center justify-between gap-2">' +
                    '<div class="flex-1">' +
                        '<div class="font-semibold text-stone-900">' + item.name + '</div>' +
                        '<div class="text-xs text-stone-500">' + formatRp(price) + ' x ' + item.qty + '</div>' +
                    '</div>' +
                    '<div class="flex items-center gap-1.5">' +
                        '<button type="button" onclick="updateQty(\'' + item.key + '\', -1)" class="w-6 h-6 rounded bg-stone-200 font-bold">-</button>' +
                        '<span class="w-5 text-center font-semibold">' + item.qty + '</span>' +
                        '<button type="button" onclick="updateQty(\'' + item.key + '\', 1)" class="w-6 h-6 rounded bg-stone-200 font-bold">+</button>' +
                    '</div>' +
                    '<div class="w-20 text-right font-semibold">' + formatRp(line) + '</div>' +
                '</div>';
            }).join('');

            const taxAndService = subtotal * ((TAX_RATE + SERVICE_RATE) / 100);
            const total = Math.round(subtotal + taxAndService);
            document.getElementById('subtotalText').textContent = formatRp(subtotal);
            document.getElementById('taxText').textContent = formatRp(taxAndService);
            document.getElementById('totalText').textContent = formatRp(total);
            document.getElementById('paidAmount').value = total;
        }

        function setPaperWidth(size) {
            const area = document.getElementById('receiptPrintArea');
            const btn58 = document.getElementById('btnPaper58');
            const btn80 = document.getElementById('btnPaper80');

            if (size === '80') {
                area.classList.remove('paper-58', 'w-[240px]');
                area.classList.add('paper-80', 'w-[320px]');
                btn80.className = 'flex-1 py-1.5 rounded-lg font-semibold bg-amber-800 text-white transition';
                btn58.className = 'flex-1 py-1.5 rounded-lg font-semibold text-stone-700 hover:bg-stone-200 transition';
            } else {
                area.classList.remove('paper-80', 'w-[320px]');
                area.classList.add('paper-58', 'w-[240px]');
                btn58.className = 'flex-1 py-1.5 rounded-lg font-semibold bg-amber-800 text-white transition';
                btn80.className = 'flex-1 py-1.5 rounded-lg font-semibold text-stone-700 hover:bg-stone-200 transition';
            }
        }

        function openReceiptModal(order) {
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
            const tableTag = normalized.table_number ? '<span class="text-stone-600 ml-1">Meja ' + normalized.table_number + '</span>' : '';

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-stone-50 bg-emerald-50/40';
            tr.innerHTML = '<td class="py-3 pr-3 font-semibold text-stone-900">' + normalized.order_number + '</td>' +
                '<td class="py-3 px-3 text-xs text-stone-600">' + normalized.time_short + '</td>' +
                '<td class="py-3 px-3 text-xs"><span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700 font-medium uppercase">' + normalized.channel + '</span>' + tableTag + '</td>' +
                '<td class="py-3 px-3 text-xs text-stone-700">' + itemSummary + '</td>' +
                '<td class="py-3 px-3 text-xs uppercase font-semibold text-stone-700">' + normalized.payment_method + '</td>' +
                '<td class="py-3 px-3 text-right font-bold text-stone-900">' + formatRp(normalized.total) + '</td>' +
                '<td class="py-3 pl-3 text-right"><button type="button" onclick="openReceiptById(' + normalized.id + ')" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-xs font-semibold">Cetak Struk</button></td>';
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
