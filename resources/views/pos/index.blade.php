@extends('layouts.app', ['title' => 'Kasir POS - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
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
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white border border-stone-200 rounded-xl px-4 py-2.5 mb-4 text-sm">
        <div>
            <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
            Shift Aktif sejak <strong>{{ $activeShift->opened_at->format('H:i') }}</strong> &bull; Modal Awal: <strong>Rp {{ number_format($activeShift->opening_cash, 0, ',', '.') }}</strong>
        </div>
        <button type="button" onclick="document.getElementById('closeShiftModal').classList.remove('hidden')" class="px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-stone-900 text-white text-xs font-semibold">
            Tutup Shift Kasir
        </button>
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

    <script>
        const TAX_RATE = {{ (float) ($tenant->tax_rate ?? 0) }};
        const SERVICE_RATE = 0;
        let activeCategory = 'all';
        let cart = [];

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
                alert('Sukses! Order ' + data.order.order_number + ' | Kembalian: ' + formatRp(data.order.change_amount));
                clearCart();
            } catch (e) {
                alert(e.message);
            } finally {
                btn.disabled = false;
            }
        }
    </script>
@endif
@endsection
