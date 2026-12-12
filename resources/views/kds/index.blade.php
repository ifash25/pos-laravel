@extends('layouts.app', ['title' => 'Layar KDS Barista - ' . ($tenant->name ?? 'KopiPOS')])

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-stone-900">Kitchen Display System (KDS)</h1>
        <p class="text-xs text-stone-500">Pantau dan perbarui status penyajian minuman & makanan secara real-time.</p>
    </div>

    <div class="flex flex-wrap gap-2 text-xs">
        @php
            $stations = ['' => 'Semua Stasiun', 'bar' => 'Bar Kopi', 'kitchen' => 'Kitchen', 'none' => 'Umum'];
        @endphp
        @foreach($stations as $key => $label)
            <a href="{{ route('kds.index', $key ? ['station' => $key] : []) }}"
               class="px-3 py-1.5 rounded-lg font-semibold {{ ($station ?? '') === $key ? 'bg-amber-800 text-white' : 'bg-white border border-stone-200 text-stone-700 hover:bg-stone-100' }}">
                {{ $label }}
            </a>
        @endforeach
        <button type="button" onclick="window.location.reload()" class="px-3 py-1.5 rounded-lg bg-stone-800 text-white font-semibold">
            Muat Ulang
        </button>
    </div>
</div>

@if($orders->isEmpty())
    <div class="bg-white rounded-2xl border border-stone-200 p-12 text-center">
        <p class="text-stone-500 font-medium">Tidak ada antrean pesanan aktif di stasiun ini.</p>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($orders as $order)
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden flex flex-col">
                <div class="bg-amber-900 text-amber-50 px-4 py-3 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-sm">{{ $order->order_number }}</div>
                        <div class="text-xs text-amber-200">
                            {{ $order->table ? $order->table->number . ' (' . $order->table->name . ')' : ($order->table_number ? 'Meja ' . $order->table_number : strtoupper($order->channel)) }}
                            @if($order->notes) &bull; {{ $order->notes }} @endif
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-amber-700 text-[11px] font-semibold">
                        {{ $order->created_at?->diffForHumans(short: true) }}
                    </span>
                </div>

                <div class="p-4 divide-y divide-stone-100 flex-1">
                    @foreach($order->items as $item)
                        <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                            <div>
                                <div class="font-bold text-sm text-stone-900">
                                    {{ $item->qty }}x {{ $item->name_snapshot }}
                                </div>
                                @if($item->note)
                                    <div class="text-xs text-red-600 mt-0.5">Catatan: {{ $item->note }}</div>
                                @endif
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $item->kds_status === 'pending' ? 'bg-stone-200 text-stone-700' : ($item->kds_status === 'cooking' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ $item->kds_status }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1">
                                @if($item->kds_status === 'pending')
                                    <button type="button" onclick="updateKdsStatus({{ $item->id }}, 'cooking')"
                                        class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">
                                        Racik
                                    </button>
                                @elseif($item->kds_status === 'cooking')
                                    <button type="button" onclick="updateKdsStatus({{ $item->id }}, 'done')"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                        Siap
                                    </button>
                                @elseif($item->kds_status === 'done')
                                    <button type="button" onclick="updateKdsStatus({{ $item->id }}, 'served')"
                                        class="px-2.5 py-1 rounded-lg bg-stone-800 hover:bg-stone-900 text-white text-xs font-semibold">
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
