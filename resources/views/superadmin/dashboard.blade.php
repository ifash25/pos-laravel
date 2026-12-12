@extends('layouts.app', ['title' => 'Panel Superadmin SaaS - KopiPOS'])

@section('content')
<div class="space-y-6">
    <!-- Statistik Platform SaaS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Total Tenant Kafe</div>
            <div class="text-2xl font-bold text-stone-900 mt-1">{{ $stats['total_tenants'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Tenant Aktif</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $stats['active_tenants'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Paket ADVANCE</div>
            <div class="text-2xl font-bold text-amber-800 mt-1">{{ $stats['advance_tenants'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-stone-500">Paket PRO &amp; BASIC</div>
            <div class="text-2xl font-bold text-stone-700 mt-1">{{ $stats['pro_tenants'] }} <span class="text-sm font-normal text-stone-400">/</span> {{ $stats['basic_tenants'] }}</div>
        </div>
    </div>

    <!-- Manajemen Harga Paket (BASIC, PRO, ADVANCE) -->
    <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="font-bold text-base text-stone-900">Manajemen Harga Paket Langganan</h2>
                <p class="text-xs text-stone-500">Atur tarif paket BASIC, PRO, dan ADVANCE yang tampil di halaman penawaran.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($plans as $plan)
                <form method="POST" action="{{ route('superadmin.plans.price', $plan) }}" class="rounded-xl border border-stone-200 p-4 space-y-3 bg-stone-50/50">
                    @csrf
                    @method('PATCH')
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900">{{ $plan->code }}</span>
                        <span class="text-xs text-stone-500">{{ $plan->duration_days }} hari</span>
                    </div>
                    <div>
                        <div class="font-bold text-sm text-stone-900">{{ $plan->name }}</div>
                        <div class="text-xs text-stone-500">Harga saat ini: Rp {{ number_format((float) $plan->price, 0, ',', '.') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="number" name="price" step="0.01" min="0" value="{{ (float) $plan->price }}" required
                            class="w-full rounded-xl border border-stone-300 bg-white px-3 py-1.5 text-sm font-mono">
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold shrink-0">
                            Update Harga
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Form Onboarding Tenant Baru -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm h-fit">
            <h2 class="font-bold text-base text-stone-900 mb-3">Daftarkan Tenant Kafe Baru</h2>
            <form method="POST" action="{{ route('superadmin.tenants.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Nama Kafe / Brand</label>
                    <input type="text" name="name" required placeholder="Kopi Nusantara"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Subdomain Tenant</label>
                    <input type="text" name="subdomain" required placeholder="kopinusantara"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Paket Langganan</label>
                        <select name="plan" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                            <option value="BASIC">BASIC</option>
                            <option value="PRO">PRO</option>
                            <option value="ADVANCE" selected>ADVANCE</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Durasi (Hari)</label>
                        <input type="number" name="duration_days" value="30" min="1" required
                            class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                </div>

                <hr class="border-stone-200">

                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Nama Pemilik (Owner)</label>
                    <input type="text" name="owner_name" required placeholder="Ahmad Fauzi"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Email Login Owner</label>
                    <input type="email" name="owner_email" required placeholder="owner@kopinusantara.id"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Kata Sandi</label>
                        <input type="password" name="owner_password" minlength="8" required placeholder="Min 8 karakter"
                            class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">PIN Kasir (6 Digit)</label>
                        <input type="text" name="owner_pin" maxlength="6" pattern="\d{6}" required placeholder="123456"
                            class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-semibold">
                    Buat Tenant & Akun Owner
                </button>
            </form>
        </div>

        <!-- Daftar Tenant Terdaftar -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <h2 class="font-bold text-base text-stone-900 mb-3">Daftar Tenant Kafe</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-2.5 pr-3">Kafe & Subdomain</th>
                            <th class="py-2.5 px-3">Statistik</th>
                            <th class="py-2.5 px-3">Masa Aktif</th>
                            <th class="py-2.5 pl-3">Kelola Langganan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($tenants as $item)
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-stone-900">{{ $item->name }}</div>
                                    <div class="text-xs text-stone-500">{{ $item->slug }} &bull; {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</div>
                                </td>
                                <td class="py-3 px-3 text-xs text-stone-600">
                                    {{ $item->users_count }} staf &bull; {{ $item->plan?->code ?? 'BASIC' }}
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    <span class="font-semibold {{ $item->subscription_ends_at && $item->subscription_ends_at->isFuture() ? 'text-emerald-700' : 'text-red-600' }}">
                                        {{ $item->subscription_ends_at ? $item->subscription_ends_at->format('d M Y') : 'Belum diatur' }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3">
                                    <form method="POST" action="{{ route('superadmin.tenants.subscription', $item) }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="plan" class="rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                            <option value="BASIC" {{ ($item->plan?->code ?? 'BASIC') === 'BASIC' ? 'selected' : '' }}>BASIC</option>
                                            <option value="PRO" {{ ($item->plan?->code ?? '') === 'PRO' ? 'selected' : '' }}>PRO</option>
                                            <option value="ADVANCE" {{ ($item->plan?->code ?? '') === 'ADVANCE' ? 'selected' : '' }}>ADVANCE</option>
                                        </select>
                                        <input type="number" name="extend_days" min="0" placeholder="+Hari"
                                            class="w-16 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                        <select name="is_active" class="rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                            <option value="1" {{ $item->is_active ? 'selected' : '' }}>Aktif</option>
                                            <option value="0" {{ ! $item->is_active ? 'selected' : '' }}>Suspend</option>
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-stone-800 text-white text-xs font-semibold">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
