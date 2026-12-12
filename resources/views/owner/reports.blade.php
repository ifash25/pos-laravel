@extends('layouts.app', ['title' => 'Laporan Transaksi - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
<div class="space-y-5 sm:space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Laporan Transaksi</h1>
            <p class="text-xs sm:text-sm text-stone-500">Rekap penjualan, HPP, laba kotor, dan rincian transaksi lunas.</p>
        </div>
        <a href="{{ route('owner.dashboard') }}" class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-stone-100 border border-stone-300 text-stone-800 text-xs font-bold transition">
            &larr; Kembali ke Backoffice
        </a>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('owner.reports') }}" class="bg-white rounded-2xl border border-stone-200/80 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-sm">
        <div>
            <label class="block text-[11px] font-semibold text-stone-600 mb-1">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-stone-600 mb-1">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-stone-600 mb-1">Kasir</label>
            <select name="cashier_id" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}" @selected((int) request('cashier_id') === $cashier->id)>{{ $cashier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-stone-600 mb-1">Metode Bayar</label>
            <select name="payment_method" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 focus:bg-white focus:ring-2 focus:ring-amber-600 focus:outline-none">
                <option value="">Semua Metode</option>
                @foreach(['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit', 'transfer' => 'Transfer'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('payment_method') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-bold transition">Terapkan</button>
            <a href="{{ route('owner.reports') }}" class="px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Reset</a>
        </div>
    </form>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Omzet</div>
            <div class="text-lg sm:text-xl font-mono font-extrabold num-tabular text-stone-900 mt-1.5">Rp {{ number_format($revenue, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Transaksi</div>
            <div class="text-lg sm:text-xl font-mono font-extrabold num-tabular text-stone-900 mt-1.5">{{ number_format($orderCount, 0, ',', '.') }}</div>
            <div class="text-[11px] text-stone-500 mt-1">Rata-rata Rp {{ number_format($averageTicket, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Total HPP</div>
            <div class="text-lg sm:text-xl font-mono font-extrabold num-tabular text-amber-800 mt-1.5">Rp {{ number_format($hppTotal, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Laba Kotor</div>
            <div class="text-lg sm:text-xl font-mono font-extrabold num-tabular {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-700' }} mt-1.5">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
            <div class="text-[11px] text-stone-600 mt-1">Margin {{ number_format($grossMarginPct, 1) }}%</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Diskon / Pajak</div>
            <div class="text-sm font-mono font-bold num-tabular text-red-700 mt-1.5">- Rp {{ number_format($discountTotal, 0, ',', '.') }}</div>
            <div class="text-sm font-mono font-bold num-tabular text-stone-600">+ Rp {{ number_format($taxTotal, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-sm text-stone-900 tracking-tight mb-3">Per Metode Bayar</h2>
            @forelse($byPayment as $row)
                <div class="flex items-center justify-between py-2 border-b border-stone-100 last:border-0 text-sm">
                    <div>
                        <div class="font-semibold text-stone-800 uppercase">{{ $row->payment_method }}</div>
                        <div class="text-[11px] text-stone-500">{{ number_format($row->orders, 0, ',', '.') }} transaksi</div>
                    </div>
                    <div class="font-mono font-bold num-tabular text-stone-900">Rp {{ number_format($row->revenue, 0, ',', '.') }}</div>
                </div>
            @empty
                <p class="text-xs text-stone-500">Tidak ada data.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-sm text-stone-900 tracking-tight mb-3">Per Channel</h2>
            @forelse($byChannel as $row)
                <div class="flex items-center justify-between py-2 border-b border-stone-100 last:border-0 text-sm">
                    <div>
                        <div class="font-semibold text-stone-800">{{ str_replace('_', ' ', ucfirst($row->channel)) }}</div>
                        <div class="text-[11px] text-stone-500">{{ number_format($row->orders, 0, ',', '.') }} transaksi</div>
                    </div>
                    <div class="font-mono font-bold num-tabular text-stone-900">Rp {{ number_format($row->revenue, 0, ',', '.') }}</div>
                </div>
            @empty
                <p class="text-xs text-stone-500">Tidak ada data.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
            <h2 class="font-extrabold text-sm text-stone-900 tracking-tight mb-3">Menu Terlaris</h2>
            @forelse($topProducts as $row)
                <div class="flex items-center justify-between py-2 border-b border-stone-100 last:border-0 text-sm gap-2">
                    <div class="min-w-0">
                        <div class="font-semibold text-stone-800 truncate">{{ $row->name_snapshot }}</div>
                        <div class="text-[11px] text-stone-500">{{ number_format($row->qty_sold, 0, ',', '.') }} terjual</div>
                    </div>
                    <div class="font-mono font-bold num-tabular text-stone-900 whitespace-nowrap">Rp {{ number_format($row->revenue, 0, ',', '.') }}</div>
                </div>
            @empty
                <p class="text-xs text-stone-500">Tidak ada data.</p>
            @endforelse
        </div>
    </div>

    <!-- Tabel Transaksi -->
    <div class="bg-white rounded-3xl border border-stone-200/80 p-4 sm:p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Rincian Transaksi</h2>
            <span class="text-xs font-mono px-2.5 py-1.5 rounded-xl bg-stone-100 text-stone-600">{{ $orders->total() }} transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left min-w-[760px]">
                <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                    <tr>
                        <th class="py-2.5 pr-3">No. Order / Waktu</th>
                        <th class="py-2.5 px-3">Kasir</th>
                        <th class="py-2.5 px-3">Channel</th>
                        <th class="py-2.5 px-3">Metode</th>
                        <th class="py-2.5 px-3 text-right">Diskon</th>
                        <th class="py-2.5 px-3 text-right">Total</th>
                        <th class="py-2.5 pl-3 text-right">HPP</th>
                        <th class="py-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($orders as $order)
                        @php $orderHpp = $order->items->sum(fn ($i) => (float) $i->hpp * (int) $i->qty); @endphp
                        <tr class="hover:bg-stone-50/80 transition align-top">
                            <td class="py-3 pr-3">
                                <div class="font-mono font-semibold text-stone-900">{{ $order->order_number }}</div>
                                <div class="text-[11px] text-stone-500">{{ $order->created_at?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="py-3 px-3 text-stone-700 whitespace-nowrap">{{ $order->cashier->name ?? '-' }}</td>
                            <td class="py-3 px-3 text-stone-700 whitespace-nowrap">{{ str_replace('_', ' ', ucfirst($order->channel)) }}{{ $order->table_number ? ' / ' . $order->table_number : '' }}</td>
                            <td class="py-3 px-3 uppercase text-stone-700">{{ $order->payment_method }}</td>
                            <td class="py-3 px-3 text-right font-mono num-tabular text-red-700">{{ $order->discount > 0 ? '- Rp ' . number_format($order->discount, 0, ',', '.') : '-' }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold num-tabular text-stone-900">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right font-mono num-tabular text-amber-800">Rp {{ number_format($orderHpp, 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">
                                <button type="button"
                                    class="void-btn px-2.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition"
                                    data-action="{{ route('owner.orders.void', $order) }}"
                                    data-order="{{ $order->order_number }}"
                                    data-total="Rp {{ number_format($order->total, 0, ',', '.') }}">
                                    Void
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-sm text-stone-500">Belum ada transaksi lunas pada rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="mt-4">{{ $orders->links() }}</div>
        @endif
    </div>
</div>

<!-- Modal Konfirmasi Void -->
<div id="voidModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-stone-200/80">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h3 class="font-bold text-lg text-stone-900">Void Transaksi</h3>
                <p class="text-xs text-stone-500 mt-0.5">Tindakan ini mengembalikan stok, poin member, dan menandai transaksi sebagai void.</p>
            </div>
            <button type="button" onclick="document.getElementById('voidModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>

        <div class="mb-4 p-3 rounded-2xl bg-red-50 border border-red-200/80 text-sm">
            <div class="font-mono font-bold text-stone-900" id="voidOrderNumber">-</div>
            <div class="text-stone-600">Total: <span class="font-mono font-semibold" id="voidOrderTotal">-</span></div>
        </div>

        <form id="voidForm" method="POST" action="" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Alasan Void <span class="text-red-600">*</span></label>
                <textarea name="reason" rows="2" required minlength="5" maxlength="255" placeholder="Mis. salah input pesanan, pelanggan batal"
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-red-500 focus:outline-none"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Kata Sandi Owner <span class="text-red-600">*</span></label>
                <input type="password" name="password" required autocomplete="current-password" placeholder="Konfirmasi identitas"
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2 text-sm focus:bg-white focus:ring-2 focus:ring-red-500 focus:outline-none">
            </div>
            <div class="flex gap-2 pt-1">
                <button type="button" onclick="document.getElementById('voidModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-red-600 hover:bg-red-700 text-white font-bold shadow-sm transition">Konfirmasi Void</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('voidModal');
        var form = document.getElementById('voidForm');

        document.querySelectorAll('.void-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                form.setAttribute('action', btn.dataset.action);
                document.getElementById('voidOrderNumber').textContent = btn.dataset.order;
                document.getElementById('voidOrderTotal').textContent = btn.dataset.total;
                form.reset();
                modal.classList.remove('hidden');
            });
        });
    })();
</script>
@endsection
