@extends('layouts.app', ['title' => 'Pesan Meja ' . ($table->number ?? '') . ' - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
<div class="max-w-2xl mx-auto pb-28">
    <div class="bg-amber-950 text-amber-50 rounded-2xl p-5 mb-5 shadow-md">
        <div class="flex items-center justify-between">
            <div>
                <span class="text-xs uppercase tracking-wider text-amber-300 font-semibold">Self-Order QR Menu</span>
                <h1 class="text-xl font-bold mt-0.5">{{ $tenant->name }}</h1>
            </div>
            <div class="text-right bg-amber-800 px-3.5 py-2 rounded-xl">
                <div class="text-[10px] uppercase text-amber-200">Meja Anda</div>
                <div class="font-bold text-base">{{ $table->number }}</div>
            </div>
        </div>
    </div>

    <div class="flex gap-2 overflow-x-auto pb-3 mb-4">
        <button type="button" onclick="filterQrCat('all')" data-cat="all" class="qr-cat px-3.5 py-1.5 rounded-full text-xs font-semibold bg-amber-800 text-white">Semua Menu</button>
        @foreach($categories as $category)
            <button type="button" onclick="filterQrCat('{{ $category->id }}')" data-cat="{{ $category->id }}" class="qr-cat px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white border border-stone-200 text-stone-700 whitespace-nowrap">
                {{ $category->name }}
            </button>
        @endforeach
    </div>

    <div class="space-y-3">
        @foreach($products as $product)
            <div class="qr-item bg-white rounded-2xl border border-stone-200 p-4 shadow-sm" data-category="{{ $product->category_id }}">
                <div class="flex justify-between items-start gap-3">
                    <div>
                        <h3 class="font-bold text-stone-900">{{ $product->name }}</h3>
                        @if($product->description)
                            <p class="text-xs text-stone-500 mt-0.5">{{ $product->description }}</p>
                        @endif
                        <div class="text-sm font-bold text-amber-800 mt-1.5">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if($product->variants->isNotEmpty())
                        @foreach($product->variants as $variant)
                            <button type="button"
                                data-product-id="{{ $product->id }}"
                                data-variant-id="{{ $variant->id }}"
                                data-name="{{ $product->name }} ({{ $variant->name }})"
                                data-price="{{ (float) $product->base_price + (float) $variant->extra_price }}"
                                onclick="addQrItem(this)"
                                class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-xs font-semibold">
                                + {{ $variant->name }} (Rp {{ number_format($product->base_price + $variant->extra_price, 0, ',', '.') }})
                            </button>
                        @endforeach
                    @else
                        <button type="button"
                            data-product-id="{{ $product->id }}"
                            data-variant-id=""
                            data-name="{{ $product->name }}"
                            data-price="{{ (float) $product->base_price }}"
                            onclick="addQrItem(this)"
                            class="px-4 py-1.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold">
                            + Tambah ke Pesanan
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

<div id="qrBottomBar" class="hidden fixed bottom-0 inset-x-0 bg-white border-t border-stone-200 shadow-lg p-4 z-40">
    <div class="max-w-2xl mx-auto flex items-center justify-between gap-4">
        <div>
            <div class="text-xs text-stone-500"><span id="qrCount">0</span> item dipilih</div>
            <div class="font-bold text-base text-stone-900" id="qrTotal">Rp 0</div>
        </div>
        <button type="button" onclick="document.getElementById('qrCheckoutModal').classList.remove('hidden')"
            class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold">
            Lihat & Kirim Pesanan
        </button>
    </div>
</div>

<div id="qrCheckoutModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-end sm:items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-4">
        <div class="flex justify-between items-center">
            <h3 class="font-bold text-lg text-stone-900">Konfirmasi Pesanan Meja {{ $table->number }}</h3>
            <button type="button" onclick="document.getElementById('qrCheckoutModal').classList.add('hidden')" class="text-stone-400 text-xl">&times;</button>
        </div>

        <div id="qrCartList" class="divide-y divide-stone-100 max-h-56 overflow-y-auto text-sm"></div>

        <div class="space-y-2">
            <input id="qrCustomerName" type="text" required placeholder="Nama Anda (Wajib diisi)"
                class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
            <input id="qrOrderNotes" type="text" placeholder="Catatan tambahan (mis. es sedikit)"
                class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
        </div>

        <div class="text-xs text-stone-500">
            Harga belum termasuk pajak ({{ $tenant->tax_rate ?? 0 }}%). Pembayaran dilakukan di kasir.
        </div>

        <button type="button" id="qrSubmitBtn" onclick="submitQrOrder()"
            class="w-full py-3 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-bold text-sm">
            Kirim Pesanan Sekarang
        </button>
    </div>
</div>

<script>
    const QR_TAX = {{ (float) ($tenant->tax_rate ?? 0) }};
    const QR_SERVICE = 0;
    let qrCart = [];

    function formatRp(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function filterQrCat(catId) {
        document.querySelectorAll('.qr-cat').forEach(btn => {
            const active = btn.dataset.cat === catId;
            btn.className = active
                ? 'qr-cat px-3.5 py-1.5 rounded-full text-xs font-semibold bg-amber-800 text-white'
                : 'qr-cat px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white border border-stone-200 text-stone-700 whitespace-nowrap';
        });
        document.querySelectorAll('.qr-item').forEach(card => {
            card.style.display = (catId === 'all' || card.dataset.category === catId) ? 'block' : 'none';
        });
    }

    function addQrItem(btn) {
        const productId = parseInt(btn.dataset.productId, 10);
        const variantId = btn.dataset.variantId ? parseInt(btn.dataset.variantId, 10) : null;
        const key = productId + '_' + (variantId ?? 'base');
        const existing = qrCart.find(i => i.key === key);
        if (existing) {
            existing.qty += 1;
        } else {
            qrCart.push({
                key: key,
                product_id: productId,
                variant_id: variantId,
                name: btn.dataset.name,
                price: parseFloat(btn.dataset.price),
                qty: 1
            });
        }
        renderQrCart();
    }

    function changeQrQty(key, delta) {
        const idx = qrCart.findIndex(i => i.key === key);
        if (idx === -1) return;
        qrCart[idx].qty += delta;
        if (qrCart[idx].qty <= 0) qrCart.splice(idx, 1);
        renderQrCart();
    }

    function renderQrCart() {
        const bar = document.getElementById('qrBottomBar');
        const list = document.getElementById('qrCartList');
        if (qrCart.length === 0) {
            bar.classList.add('hidden');
            document.getElementById('qrCheckoutModal').classList.add('hidden');
            return;
        }
        bar.classList.remove('hidden');

        let subtotal = 0;
        let count = 0;
        list.innerHTML = qrCart.map(item => {
            subtotal += item.price * item.qty;
            count += item.qty;
            return '<div class="py-2.5 flex items-center justify-between gap-2">' +
                '<div class="flex-1"><div class="font-semibold">' + item.name + '</div><div class="text-xs text-stone-500">' + formatRp(item.price) + '</div></div>' +
                '<div class="flex items-center gap-2">' +
                    '<button type="button" onclick="changeQrQty(\'' + item.key + '\', -1)" class="w-6 h-6 rounded bg-stone-200 font-bold">-</button>' +
                    '<span class="font-semibold">' + item.qty + '</span>' +
                    '<button type="button" onclick="changeQrQty(\'' + item.key + '\', 1)" class="w-6 h-6 rounded bg-stone-200 font-bold">+</button>' +
                '</div>' +
            '</div>';
        }).join('');

        const estTotal = subtotal * (1 + (QR_TAX + QR_SERVICE) / 100);
        document.getElementById('qrCount').textContent = count;
        document.getElementById('qrTotal').textContent = formatRp(estTotal) + ' (est.)';
    }

    async function submitQrOrder() {
        const customerName = document.getElementById('qrCustomerName').value.trim();
        if (!customerName) return alert('Silakan isi nama Anda terlebih dahulu.');
        const btn = document.getElementById('qrSubmitBtn');
        btn.disabled = true;

        try {
            const res = await fetch('{{ route('qr.orders.store', $qr->token) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    customer_name: customerName,
                    notes: document.getElementById('qrOrderNotes').value || null,
                    items: qrCart.map(i => ({
                        product_id: i.product_id,
                        variant_id: i.variant_id,
                        qty: i.qty
                    }))
                })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal mengirim pesanan.');
            alert('Pesanan ' + data.order.order_number + ' berhasil dikirim! Silakan tunggu pesanan di meja Anda.');
            qrCart = [];
            renderQrCart();
        } catch (e) {
            alert(e.message);
        } finally {
            btn.disabled = false;
        }
    }
</script>
@endsection
