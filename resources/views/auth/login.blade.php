@extends('layouts.app', ['title' => 'Masuk - ' . ($tenant->name ?? 'KopiPOS SaaS')])

@section('content')
<div class="min-h-[80vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-stone-200 p-8">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-amber-800 text-white text-2xl font-bold mb-3">
                K
            </div>
            <h1 class="text-2xl font-bold text-stone-900">{{ $tenant->name ?? 'KopiPOS Platform' }}</h1>
            <p class="text-sm text-stone-500 mt-1">
                {{ $tenant ? 'Masuk ke terminal kasir & operasional kafe' : 'Panel Superadmin Multi-Tenant SaaS' }}
            </p>
        </div>

        <form method="POST" action="{{ route('login.attempt', $tenant ? ['tenant' => $tenant->slug] : []) }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-stone-700 mb-1">Email Akun</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="{{ $tenant ? 'owner@kopisenja.id' : 'superadmin@kopipos.id' }}"
                    class="w-full rounded-xl border border-stone-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-stone-700 mb-1">Kata Sandi</label>
                <input id="password" type="password" name="password" required placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢"
                    class="w-full rounded-xl border border-stone-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-600 focus:outline-none">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-stone-600">
                    <input type="checkbox" name="remember" class="rounded border-stone-300 text-amber-700 focus:ring-amber-600">
                    <span>Ingat sesi ini</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-semibold transition">
                Masuk Sekarang
            </button>
        </form>
    </div>
</div>
@endsection
