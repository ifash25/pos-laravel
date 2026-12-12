<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($tenant->name ?? 'KopiPOS SaaS') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 text-stone-800 antialiased min-h-screen flex flex-col">
    @auth
    <header class="bg-amber-950 text-amber-50 shadow-md sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-amber-600 font-bold text-white">K</span>
                <div>
                    <div class="font-semibold leading-tight">{{ $tenant->name ?? 'KopiPOS Platform' }}</div>
                    <div class="text-xs text-amber-300">
                        {{ auth()->user()->name }} &bull; <span class="uppercase font-medium">{{ auth()->user()->role }}</span>
                        @if(isset($tenant))
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-800 text-[10px]">{{ $tenant->plan?->code ?? 'BASIC' }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <nav class="flex items-center gap-2 text-sm">
                @if(auth()->user()->role === 'superadmin')
                    <a href="{{ route('superadmin.dashboard') }}" class="px-3 py-1.5 rounded-lg hover:bg-amber-900">Tenant SaaS</a>
                @else
                    @if(in_array(auth()->user()->role, ['owner', 'kasir']))
                        <a href="{{ route('pos.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-amber-700 font-semibold' : 'hover:bg-amber-900' }}">Kasir POS</a>
                    @endif
                    @if(isset($tenant) && ($tenant->plan?->code === 'ADVANCE') && in_array(auth()->user()->role, ['owner', 'barista']))
                        <a href="{{ route('kds.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('kds.*') ? 'bg-amber-700 font-semibold' : 'hover:bg-amber-900' }}">Layar KDS</a>
                    @endif
                    @if(auth()->user()->role === 'owner')
                        <a href="{{ route('owner.dashboard') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('owner.*') ? 'bg-amber-700 font-semibold' : 'hover:bg-amber-900' }}">Backoffice</a>
                    @endif
                    <button type="button" onclick="document.getElementById('pinModal').classList.remove('hidden')" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-medium">
                        Ganti PIN
                    </button>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-red-700 text-stone-200">Keluar</button>
                </form>
            </nav>
        </div>
    </header>
    @endauth

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 py-5">
        @if(session('success'))
            <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @auth
    @if(auth()->user()->role !== 'superadmin')
    <div id="pinModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-lg text-stone-900">Ganti Staf (PIN 6 Digit)</h3>
                <button type="button" onclick="document.getElementById('pinModal').classList.add('hidden')" class="text-stone-400 hover:text-stone-700">&times;</button>
            </div>
            <form method="POST" action="{{ route('auth.switch-pin') }}" class="space-y-4">
                @csrf
                <input type="password" name="pin" maxlength="6" pattern="\d{6}" inputmode="numeric" required placeholder="Masukkan 6 digit PIN"
                    class="w-full text-center tracking-[0.5em] text-xl font-bold border border-stone-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-amber-600 focus:outline-none">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-semibold">Beralih Staf</button>
            </form>
        </div>
    </div>
    @endif
    @endauth
</body>
</html>
