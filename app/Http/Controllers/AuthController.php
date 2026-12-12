<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function showLogin(): View
    {
        return view('auth.login', [
            'tenant' => $this->tenantContext->tenant(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $tenant = $this->tenantContext->tenant();

        $user = User::query()
            ->where('email', $credentials['email'])
            ->where('is_active', true)
            ->when(
                $tenant,
                fn ($q) => $q->where('tenant_id', $tenant->id)
            )
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai dengan tenant aktif.'])
                ->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended($this->redirectPathFor($user));
    }

    public function switchByPin(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string', 'size:6'],
        ]);

        $tenant = $this->tenantContext->tenant();
        if (! $tenant) {
            return response()->json(['message' => 'Konteks tenant tidak ditemukan.'], 403);
        }

        $staff = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->whereNotNull('pin_hash')
            ->get()
            ->first(fn (User $u) => Hash::check($data['pin'], $u->pin_hash));

        if (! $staff) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'PIN staf tidak valid.'], 422);
            }

            return back()->with('error', 'PIN staf tidak valid.');
        }

        Auth::login($staff);
        $request->session()->regenerate();

        $redirect = $this->redirectPathFor($staff);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Berhasil beralih ke {$staff->name} ({$staff->role}).",
                'user' => $staff->only(['id', 'name', 'role']),
                'redirect' => $redirect,
            ]);
        }

        return redirect($redirect)->with('success', "Aktif sebagai {$staff->name}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectPathFor(User $user): string
    {
        return match ($user->role) {
            'superadmin' => route('superadmin.dashboard'),
            'barista' => route('kds.index'),
            default => route('pos.index'),
        };
    }
}
