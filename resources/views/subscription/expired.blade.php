<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Langganan Berakhir &mdash; KopiPOS</title>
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
</head>
<body class="min-h-screen bg-[#f6f4f0] text-stone-800 antialiased flex items-center justify-center p-4">
    <div class="max-w-lg w-full bg-white rounded-3xl border border-stone-200/90 shadow-xl p-6 sm:p-8 space-y-5">
        <div class="flex items-center justify-between border-b border-stone-100 pb-4">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-amber-700 font-extrabold text-white">K</span>
                <span class="font-extrabold text-base text-stone-900">KopiPOS</span>
            </div>
            <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 font-mono text-xs font-bold">EXPIRED / INACTIVE</span>
        </div>

        <div class="space-y-2">
            <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Masa Langganan Kedai Tidak Aktif</h1>
            <p class="text-sm text-stone-600 leading-relaxed">
                Akses ke modul operasional kasir, KDS, maupun backoffice sementara dijeda karena masa aktif langganan tenant telah berakhir atau berstatus nonaktif.
            </p>
        </div>

        @if(isset($tenant) && $tenant)
            <div class="bg-stone-50 rounded-2xl border border-stone-200/80 p-4 text-xs space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-stone-500">Outlet / Tenant</span>
                    <span class="font-bold text-stone-900">{{ $tenant->name }} ({{ $tenant->slug }})</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-stone-500">Paket Saat Ini</span>
                    <span class="font-mono font-bold text-amber-900">{{ $tenant->plan?->code ?? 'BASIC' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-stone-500">Status Langganan</span>
                    <span class="font-mono font-semibold text-red-700">{{ $tenant->subscription_status ?? 'inactive' }}</span>
                </div>
                @if($tenant->subscription_ends_at)
                    <div class="flex items-center justify-between">
                        <span class="text-stone-500">Berakhir Pada</span>
                        <span class="font-mono text-stone-700">{{ $tenant->subscription_ends_at->format('d M Y H:i') }}</span>
                    </div>
                @endif
            </div>
        @endif

        <div class="flex flex-col sm:flex-row gap-2.5 pt-1 relative z-10">
            <a href="{{ route('landing', ['from' => 'expired']) }}#paket" class="flex-1 py-3 px-4 rounded-2xl bg-amber-700 hover:bg-amber-800 text-white font-bold text-sm text-center transition cursor-pointer select-none">
                Lihat Paket &amp; Perpanjang
            </a>
            @if(auth()->check() && Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}" class="sm:w-auto">
                    @csrf
                    <button type="submit" class="w-full py-3 px-4 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-800 font-semibold text-sm transition">
                        Keluar Akun
                    </button>
                </form>
            @elseif(Route::has('login'))
                <a href="{{ route('login') }}" class="py-3 px-4 rounded-2xl bg-stone-100 hover:bg-stone-200 text-stone-800 font-semibold text-sm text-center transition">
                    Halaman Login
                </a>
            @endif
        </div>
    </div>
</body>
</html>
