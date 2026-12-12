<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($tenant->name ?? 'KopiPOS SaaS') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        .num-tabular {
            font-variant-numeric: tabular-nums;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="bg-[#f6f4f0] text-stone-800 antialiased min-h-screen flex flex-col selection:bg-amber-200 selection:text-amber-950">
    @auth
    <header class="bg-gradient-to-r from-stone-950 via-amber-950 to-stone-950 text-amber-50 border-b border-amber-800/40 shadow-sm sticky top-0 z-30 backdrop-blur">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex items-center justify-center w-9 h-9 shrink-0 rounded-xl bg-gradient-to-br from-amber-500 to-amber-700 font-extrabold text-white shadow-inner ring-1 ring-amber-300/30">K</span>
                <div class="min-w-0">
                    <div class="font-bold text-sm sm:text-base leading-tight truncate tracking-tight">{{ $tenant->name ?? 'KopiPOS Platform' }}</div>
                    <div class="text-[11px] text-amber-300/90 flex items-center gap-1.5 truncate">
                        <span class="truncate">{{ auth()->user()->name }}</span>
                        <span>&bull;</span>
                        <span class="uppercase font-semibold tracking-wider text-amber-200">{{ auth()->user()->role }}</span>
                        @if(isset($tenant))
                            <span class="px-1.5 py-0.5 rounded-md bg-amber-500/20 text-amber-200 border border-amber-400/20 text-[10px] font-semibold">{{ $tenant->plan?->code ?? 'BASIC' }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <nav class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm overflow-x-auto no-scrollbar max-w-[56vw] sm:max-w-none">
                @if(auth()->user()->role === 'superadmin')
                    <a href="{{ route('superadmin.dashboard') }}" class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ request()->routeIs('superadmin.*') ? 'bg-amber-600 text-white font-semibold shadow-sm' : 'text-amber-100 hover:bg-white/10' }}">Tenant SaaS</a>
                @else
                    @if(in_array(auth()->user()->role, ['owner', 'kasir']))
                        <a href="{{ route('pos.index') }}" class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ request()->routeIs('pos.*') ? 'bg-amber-600 text-white font-semibold shadow-sm' : 'text-amber-100 hover:bg-white/10' }}">Kasir POS</a>
                    @endif
                    @if(isset($tenant) && ($tenant->plan?->code === 'ADVANCE') && in_array(auth()->user()->role, ['owner', 'barista', 'kasir']))
                        <a href="{{ route('kds.index') }}" class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ request()->routeIs('kds.*') ? 'bg-amber-600 text-white font-semibold shadow-sm' : 'text-amber-100 hover:bg-white/10' }}">Layar KDS</a>
                    @endif
                    @if(auth()->user()->role === 'owner')
                        <a href="{{ route('owner.dashboard') }}" class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ request()->routeIs('owner.dashboard') ? 'bg-amber-600 text-white font-semibold shadow-sm' : 'text-amber-100 hover:bg-white/10' }}">Backoffice</a>
                        <a href="{{ route('owner.reports') }}" class="px-3 py-1.5 rounded-xl whitespace-nowrap transition {{ request()->routeIs('owner.reports') ? 'bg-amber-600 text-white font-semibold shadow-sm' : 'text-amber-100 hover:bg-white/10' }}">Laporan</a>
                    @endif
                    <button type="button" onclick="document.getElementById('pinModal').classList.remove('hidden')" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-100 border border-amber-400/25 font-medium whitespace-nowrap transition">
                        PIN
                    </button>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="inline shrink-0">
                    @csrf
                    <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-stone-800/90 hover:bg-red-600 text-stone-200 hover:text-white whitespace-nowrap transition">Keluar</button>
                </form>
            </nav>
        </div>
    </header>
    @endauth

    <main class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-6 pb-24 lg:pb-8">
        @if(session('success'))
            <div class="mb-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 text-sm text-emerald-900 shadow-sm">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-2xl bg-red-50 border border-red-200/80 px-4 py-3 text-sm text-red-900 shadow-sm">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-2xl bg-red-50 border border-red-200/80 px-4 py-3 text-sm text-red-900 shadow-sm">
                <ul class="list-disc list-inside space-y-0.5">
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
    <div id="pinModal" class="hidden fixed inset-0 bg-stone-950/65 backdrop-blur-xs z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-stone-200/80">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="font-bold text-lg text-stone-900">Ganti Staf</h3>
                    <p class="text-xs text-stone-500">Masukkan PIN 6 digit staf aktif</p>
                </div>
                <button type="button" onclick="document.getElementById('pinModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center text-lg leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('auth.switch-pin') }}" class="space-y-4">
                @csrf
                <input type="password" name="pin" maxlength="6" pattern="\d{6}" inputmode="numeric" required placeholder="â€¢â€¢â€¢â€¢â€¢â€¢"
                    class="w-full text-center tracking-[0.55em] text-2xl font-mono font-bold border border-stone-300 rounded-2xl px-4 py-3.5 focus:ring-2 focus:ring-amber-600 focus:border-amber-600 focus:outline-none">
                <button type="submit" class="w-full py-3 rounded-2xl bg-amber-700 hover:bg-amber-800 active:scale-[0.99] text-white font-semibold shadow-sm transition">Beralih Staf</button>
            </form>
        </div>
    </div>
    @endif
    @endauth

    <!-- Global Password Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const eyeOpen = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>';
            const eyeClosed = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>';

            document.querySelectorAll('input[type="password"]').forEach(function (input) {
                // Skip if already wrapped
                if (input.parentElement.classList.contains('password-wrapper')) return;

                // Create wrapper
                const wrapper = document.createElement('div');
                wrapper.className = 'relative password-wrapper';
                
                // Insert wrapper before input and move input inside
                input.parentNode.insertBefore(wrapper, input);
                wrapper.appendChild(input);

                // Add padding to prevent text overlap with icon
                input.classList.add('pr-10');

                // Create toggle button
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'absolute inset-y-0 right-0 flex items-center pr-3 text-stone-400 hover:text-stone-600 focus:outline-none';
                btn.innerHTML = eyeOpen;

                // Toggle logic
                btn.addEventListener('click', function () {
                    if (input.type === 'password') {
                        input.type = 'text';
                        btn.innerHTML = eyeClosed;
                    } else {
                        input.type = 'password';
                        btn.innerHTML = eyeOpen;
                    }
                });

                wrapper.appendChild(btn);
            });
        });
    </script>
</body>
</html>
