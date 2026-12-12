@extends('layouts.app', ['title' => 'Panel Superadmin SaaS - KopiPOS'])

@section('content')
<div class="space-y-6">
    <!-- Statistik Platform SaaS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-amber-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Total Tenant Kafe</div>
                <div class="text-2xl font-extrabold text-stone-900 mt-0.5">{{ $stats['total_tenants'] }}</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Tenant Aktif</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-0.5">{{ $stats['active_tenants'] }}</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-stone-100 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-stone-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Paket ADVANCE</div>
                <div class="text-2xl font-extrabold text-stone-900 mt-0.5">{{ $stats['advance_tenants'] }}</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500">PRO &amp; BASIC</div>
                <div class="text-xl font-extrabold text-stone-700 mt-1">{{ $stats['pro_tenants'] }} <span class="text-stone-300 text-sm">/</span> {{ $stats['basic_tenants'] }}</div>
            </div>
        </div>
    </div>

    <!-- Manajemen Harga Paket (BASIC, PRO, ADVANCE) -->
    <div class="bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs">
        <div class="mb-4">
            <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Manajemen Harga Paket</h2>
            <p class="text-xs text-stone-500 mt-0.5">Atur tarif paket BASIC, PRO, dan ADVANCE yang tampil di halaman penawaran.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($plans as $plan)
                @php $isAdvance = $plan->code === 'ADVANCE'; @endphp
                <form method="POST" action="{{ route('superadmin.plans.price', $plan) }}" 
                      class="rounded-2xl border {{ $isAdvance ? 'border-amber-400 bg-amber-50/30' : 'border-stone-200 bg-stone-50/50' }} p-4 space-y-3 relative overflow-hidden">
                    @if($isAdvance)
                        <div class="absolute top-0 right-0 bg-amber-500 text-white text-[10px] font-bold px-3 py-1 rounded-bl-lg">POPULER</div>
                    @endif
                    @csrf
                    @method('PATCH')
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-md {{ $isAdvance ? 'bg-amber-200 text-amber-900' : 'bg-stone-200 text-stone-700' }}">{{ $plan->code }}</span>
                        <span class="text-xs text-stone-500">{{ $plan->duration_days }} hari</span>
                    </div>
                    <div>
                        <div class="font-bold text-sm text-stone-900">{{ $plan->name }}</div>
                        <div class="text-xs text-stone-500 mt-0.5">Saat ini: Rp {{ number_format((float) $plan->price, 0, ',', '.') }}</div>
                    </div>
                    <div class="space-y-2 pt-1">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-stone-500 text-xs font-semibold">Rp</span>
                            <input type="number" name="price" step="0.01" min="0" value="{{ (float) $plan->price }}" required
                                class="w-full rounded-xl border border-stone-300 bg-white pl-9 pr-3 py-2 text-sm font-mono font-semibold text-stone-900 focus:ring-2 focus:ring-amber-600 focus:border-amber-600 outline-none transition">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl {{ $isAdvance ? 'bg-amber-700 hover:bg-amber-800 text-white' : 'bg-stone-800 hover:bg-stone-900 text-white' }} text-xs font-bold shadow-sm transition">
                            Update Harga
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <!-- Form Onboarding Tenant Baru -->
        <div class="xl:col-span-4 bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs">
            <div class="mb-4">
                <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Daftarkan Tenant</h2>
                <p class="text-xs text-stone-500 mt-0.5">Buat akun kafe baru beserta akses Owner.</p>
            </div>
            <form method="POST" action="{{ route('superadmin.tenants.store') }}" class="space-y-4 text-sm">
                @csrf
                
                <div class="space-y-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400 border-b border-stone-100 pb-1">Informasi Kafe</div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Kafe / Brand</label>
                        <input type="text" name="name" id="tenantName" required placeholder="Mis. Kopi Nusantara"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Subdomain (URL)</label>
                        <div class="flex rounded-xl overflow-hidden border border-stone-300 bg-stone-50/50 focus-within:ring-2 focus-within:ring-amber-600 focus-within:bg-white transition">
                            <input type="text" name="subdomain" id="tenantSlug" required placeholder="kopi-nusantara"
                                class="w-full px-3 py-2.5 bg-transparent outline-none font-mono text-xs">
                            <span class="inline-flex items-center px-3 bg-stone-100 border-l border-stone-300 text-stone-500 text-xs">.kopipos.id</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Paket</label>
                            <select name="plan" class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                                <option value="BASIC">BASIC</option>
                                <option value="PRO">PRO</option>
                                <option value="ADVANCE" selected>ADVANCE</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Durasi (Hari)</label>
                            <input type="number" name="duration_days" value="30" min="1" required
                                class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                        </div>
                    </div>
                </div>

                <div class="space-y-3 pt-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400 border-b border-stone-100 pb-1">Akses Pemilik (Owner)</div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="owner_name" required placeholder="Ahmad Fauzi"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Email Login</label>
                        <input type="email" name="owner_email" required placeholder="owner@kopinusantara.id"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Password</label>
                            <input type="password" name="owner_password" minlength="8" required placeholder="Min 8 char"
                                class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">PIN (6 Digit)</label>
                            <input type="text" name="owner_pin" maxlength="6" pattern="\d{6}" required placeholder="123456"
                                class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2.5 font-mono focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-stone-900 hover:bg-stone-800 text-white font-bold text-sm shadow-sm transition mt-2">
                    Buat Tenant Baru
                </button>
            </form>
        </div>

        <!-- Daftar Tenant Terdaftar -->
        <div class="xl:col-span-8 bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-extrabold text-base text-stone-900 tracking-tight">Daftar Tenant Kafe</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Kelola status dan perpanjangan masa aktif kafe.</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"></path></svg>
                        <input type="text" id="tenantSearch" placeholder="Cari kafe / subdomain..."
                            class="w-full sm:w-56 rounded-xl border border-stone-300 bg-stone-50/50 pl-9 pr-3 py-2 text-xs focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    </div>
                    <select id="tenantStatusFilter" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                        <option value="all">Semua Status</option>
                        <option value="1">Aktif</option>
                        <option value="0">Suspend</option>
                    </select>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-[11px] uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="py-3 pr-3">Kafe &amp; Subdomain</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Statistik</th>
                            <th class="py-3 px-3">Masa Aktif</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($tenants as $item)
                            <tr class="hover:bg-stone-50/80 transition tenant-row" data-name="{{ strtolower($item->name) }} {{ strtolower($item->slug) }}" data-active="{{ $item->is_active ? '1' : '0' }}">
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-stone-900">{{ $item->name }}</div>
                                    <div class="text-xs text-stone-500 font-mono mt-0.5">{{ $item->slug }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    @if($item->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-xs font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-red-50 text-red-700 border border-red-200/60 text-xs font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Suspend
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-xs text-stone-600">
                                    <span class="font-bold text-stone-800">{{ $item->plan?->code ?? 'BASIC' }}</span><br>
                                    {{ $item->users_count }} staf
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    <span class="font-semibold {{ $item->subscription_ends_at && $item->subscription_ends_at->isFuture() ? 'text-stone-800' : 'text-red-600' }}">
                                        {{ $item->subscription_ends_at ? $item->subscription_ends_at->format('d M Y') : '-' }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                            class="manage-sub-btn px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 border border-stone-200 text-stone-800 text-xs font-bold transition"
                                            data-action="{{ route('superadmin.tenants.subscription', $item) }}"
                                            data-name="{{ $item->name }}"
                                            data-plan="{{ $item->plan?->code ?? 'BASIC' }}"
                                            data-active="{{ $item->is_active ? '1' : '0' }}">
                                            Kelola
                                        </button>
                                        <button type="button"
                                            class="edit-tenant-btn px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-800 text-xs font-bold transition"
                                            data-action="{{ route('superadmin.tenants.update', $item) }}"
                                            data-name="{{ $item->name }}"
                                            data-subdomain="{{ $item->slug }}"
                                            data-owner-name="{{ $item->owner_name }}"
                                            data-owner-email="{{ $item->owner_email }}">
                                            Edit
                                        </button>
                                        <button type="button"
                                            class="delete-tenant-btn px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition"
                                            data-action="{{ route('superadmin.tenants.destroy', $item) }}"
                                            data-name="{{ $item->name }}">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="tenantEmptyRow" class="hidden">
                            <td colspan="5" class="py-6 text-center text-xs text-stone-400">Tidak ada tenant yang cocok dengan filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kelola Langganan -->
<div id="manageSubModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-stone-200/80">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h3 class="font-bold text-lg text-stone-900">Kelola Langganan</h3>
                <p class="text-xs text-stone-500 font-semibold mt-0.5" id="modalTenantName">-</p>
            </div>
            <button type="button" onclick="document.getElementById('manageSubModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>

        <form id="manageSubForm" method="POST" class="space-y-4 text-sm">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Ubah Paket</label>
                <select name="plan" id="modalPlan" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    <option value="BASIC">BASIC</option>
                    <option value="PRO">PRO</option>
                    <option value="ADVANCE">ADVANCE</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Perpanjang Masa Aktif</label>
                <div class="flex items-center gap-2">
                    <span class="text-stone-500 text-sm">+</span>
                    <input type="number" name="extend_days" min="1" placeholder="Mis. 30"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    <span class="text-stone-500 text-sm font-medium">Hari</span>
                </div>
                <p class="text-[10px] text-stone-400 mt-1">Biarkan kosong jika tidak ingin memperpanjang.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Status Akun</label>
                <select name="is_active" id="modalActive" class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
                    <option value="1">Aktif</option>
                    <option value="0">Suspend (Nonaktif)</option>
                </select>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('manageSubModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-bold shadow-sm transition">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Tenant -->
<div id="editTenantModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-stone-200/80">
        <div class="flex justify-between items-start mb-4">
            <h3 class="font-bold text-lg text-stone-900">Edit Data Tenant</h3>
            <button type="button" onclick="document.getElementById('editTenantModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <form id="editTenantForm" method="POST" class="space-y-4 text-sm">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Kafe / Brand</label>
                <input type="text" name="name" id="editName" required
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Subdomain (URL)</label>
                <input type="text" name="subdomain" id="editSubdomain" required
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 font-mono text-xs focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Owner</label>
                <input type="text" name="owner_name" id="editOwnerName" required
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Email Owner</label>
                <input type="email" name="owner_email" id="editOwnerEmail" required
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-amber-600 outline-none transition">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('editTenantModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-blue-700 hover:bg-blue-800 text-white font-bold shadow-sm transition">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus Tenant -->
<div id="deleteTenantModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-red-200/80">
        <div class="flex justify-between items-start mb-4">
            <h3 class="font-bold text-lg text-red-700">Hapus Tenant</h3>
            <button type="button" onclick="document.getElementById('deleteTenantModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <form id="deleteTenantForm" method="POST" class="space-y-4 text-sm">
            @csrf
            @method('DELETE')
            <div class="rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-800">
                <strong class="font-bold">Peringatan!</strong> Menghapus tenant <span id="deleteTenantName" class="font-bold"></span> akan menghapus <em>seluruh</em> data operasional (produk, pesanan, staf, dll). Tindakan ini tidak bisa dibatalkan.
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Ketik nama tenant untuk konfirmasi</label>
                <input type="text" name="confirm_name" id="deleteConfirmName" required autocomplete="off"
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/70 px-3 py-2.5 focus:bg-white focus:ring-2 focus:ring-red-600 outline-none transition">
                @error('confirm_name')
                    <p class="text-[11px] text-red-600 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" onclick="document.getElementById('deleteTenantModal').classList.add('hidden')" class="flex-1 py-2.5 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">Batal</button>
                <button type="submit" id="deleteSubmitBtn" disabled class="flex-1 py-2.5 rounded-2xl bg-red-700 hover:bg-red-800 text-white font-bold shadow-sm transition disabled:opacity-40 disabled:cursor-not-allowed">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

<script>
    // --- 1. Auto Generate Slug ---
    document.getElementById('tenantName').addEventListener('input', function(e) {
        const slugInput = document.getElementById('tenantSlug');
        // Hanya generate jika user belum mengubah slug secara manual (opsional)
        const val = e.target.value.toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '') // hapus karakter non-alfanumerik
            .replace(/\s+/g, '-')        // ganti spasi dengan dash
            .replace(/-+/g, '-');        // hapus dash beruntun
        slugInput.value = val;
    });

    // --- 2. Populate & Open Modal Kelola Langganan ---
    document.querySelectorAll('.manage-sub-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const form = document.getElementById('manageSubForm');
            form.setAttribute('action', btn.dataset.action);
            
            document.getElementById('modalTenantName').textContent = btn.dataset.name;
            document.getElementById('modalPlan').value = btn.dataset.plan;
            document.getElementById('modalActive').value = btn.dataset.active;
            
            // Clear extend days every time modal opens
            form.querySelector('input[name="extend_days"]').value = '';

            document.getElementById('manageSubModal').classList.remove('hidden');
        });
    });

    // --- 3. Filter Tenant Table ---
    const searchInput = document.getElementById('tenantSearch');
    const statusFilter = document.getElementById('tenantStatusFilter');
    const emptyRow = document.getElementById('tenantEmptyRow');
    function filterTenants() {
        const q = searchInput.value.toLowerCase().trim();
        const status = statusFilter.value;
        let visible = 0;
        document.querySelectorAll('.tenant-row').forEach(function(row) {
            const matchesText = !q || row.dataset.name.includes(q);
            const matchesStatus = status === 'all' || row.dataset.active === status;
            const show = matchesText && matchesStatus;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);
    }
    if (searchInput && statusFilter) {
        searchInput.addEventListener('input', filterTenants);
        statusFilter.addEventListener('change', filterTenants);
    }

    // --- 4. Edit Tenant Modal ---
    document.querySelectorAll('.edit-tenant-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const form = document.getElementById('editTenantForm');
            form.setAttribute('action', btn.dataset.action);
            document.getElementById('editName').value = btn.dataset.name;
            document.getElementById('editSubdomain').value = btn.dataset.subdomain;
            document.getElementById('editOwnerName').value = btn.dataset.ownerName;
            document.getElementById('editOwnerEmail').value = btn.dataset.ownerEmail;
            document.getElementById('editTenantModal').classList.remove('hidden');
        });
    });

    // --- 5. Delete Tenant Modal (typed confirmation) ---
    document.querySelectorAll('.delete-tenant-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const form = document.getElementById('deleteTenantForm');
            form.setAttribute('action', btn.dataset.action);
            const expected = btn.dataset.name;
            document.getElementById('deleteTenantName').textContent = expected;
            const input = document.getElementById('deleteConfirmName');
            const submit = document.getElementById('deleteSubmitBtn');
            input.value = '';
            submit.disabled = true;
            input.oninput = function() {
                submit.disabled = input.value.trim().toLowerCase() !== expected.trim().toLowerCase();
            };
            document.getElementById('deleteTenantModal').classList.remove('hidden');
        });
    });

    // Re-open delete modal if a confirm_name error came back from server
    @if($errors->has('confirm_name'))
        document.getElementById('deleteTenantModal').classList.remove('hidden');
    @endif
</script>
@endsection