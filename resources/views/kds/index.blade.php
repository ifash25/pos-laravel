@extends('layouts.app', ['title' => 'Layar KDS Barista - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Kitchen Display System (KDS)</h1>
        <p class="text-xs sm:text-sm text-stone-500">Pantau dan perbarui status penyajian minuman &amp; makanan secara real-time.</p>
    </div>

    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 sm:pb-0 text-xs">
        @php
            $stations = ['' => 'Semua Stasiun', 'bar' => 'Bar Kopi', 'kitchen' => 'Kitchen', 'none' => 'Umum'];
        @endphp
        @foreach($stations as $key => $label)
            <a href="{{ route('kds.index', $key ? ['station' => $key] : []) }}"
               class="px-3.5 py-2 rounded-xl font-semibold whitespace-nowrap transition {{ ($station ?? '') === $key ? 'bg-amber-800 text-white shadow-xs' : 'bg-white border border-stone-200/80 text-stone-700 hover:bg-stone-100' }}">
                {{ $label }}
            </a>
        @endforeach
        <button type="button" onclick="window.location.reload()" class="px-3.5 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-white font-semibold whitespace-nowrap transition">
            Muat Ulang
        </button>
    </div>
</div>

@if($orders->isEmpty())
    <div class="bg-white rounded-3xl border border-stone-200/80 p-12 text-center shadow-xs">
        <p class="text-stone-500 font-medium text-sm">Tidak ada antrean pesanan aktif di stasiun ini.</p>
    </div>
@else
    <div id="ordersGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-start">
        @foreach($orders as $order)
            <div class="bg-white rounded-3xl border border-stone-200/80 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col">
                <div class="bg-gradient-to-r from-stone-900 via-amber-950 to-amber-900 text-amber-50 px-4 py-3.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-mono font-bold text-sm tracking-tight">{{ $order->order_number }}</div>
                        <div class="text-xs text-amber-200/90 truncate mt-0.5">
                            {{ $order->table ? $order->table->number . ' (' . $order->table->name . ')' : ($order->table_number ? 'Meja ' . $order->table_number : strtoupper($order->channel)) }}
                            @if($order->notes) &bull; {{ $order->notes }} @endif
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white/15 border border-white/15 font-mono text-[11px] font-semibold shrink-0">
                        {{ $order->created_at?->diffForHumans(short: true) }}
                    </span>
                </div>

                <div class="p-4 divide-y divide-stone-100 flex-1">
                    @foreach($order->items as $item)
                        <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-stone-900">
                                    <span class="font-mono text-amber-800">{{ $item->qty }}x</span> {{ $item->name_snapshot }}
                                </div>
                                @if($item->note)
                                    <div class="text-xs text-red-600 font-medium mt-0.5">Catatan: {{ $item->note }}</div>
                                @endif
                                <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $item->kds_status === 'pending' ? 'bg-stone-200/80 text-stone-700' : ($item->kds_status === 'cooking' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ $item->kds_status }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1.5 shrink-0">
                                @if($item->kds_status === 'pending')
                                    <button type="button" onclick="updateKdsStatus({{ $item->id }}, 'cooking')"
                                        class="px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition">
                                        Racik
                                    </button>
                                @elseif($item->kds_status === 'cooking')
                                    <button type="button" onclick="updateKdsStatus({{ $item->id }}, 'done')"
                                        class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition">
                                        Siap
                                    </button>
                                @elseif($item->kds_status === 'done')
                                    <button type="button" onclick="updateKdsStatus({{ $item->id }}, 'served')"
                                        class="px-3 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition">
                                        Sajikan
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif

<script>
    async function updateKdsStatus(itemId, status) {
        try {
            const res = await fetch('/kds/items/' + itemId + '/status', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ kds_status: status })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal memperbarui status.');
            window.location.reload();
        } catch (e) {
            alert(e.message);
        }
    }
</script>
@endsection
