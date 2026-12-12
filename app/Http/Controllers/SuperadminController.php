<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperadminController extends Controller
{
    public function dashboard(): View
    {
        $tenants = Tenant::query()
            ->with('plan')
            ->withCount(['users'])
            ->latest()
            ->get();

        $plans = SubscriptionPlan::query()
            ->orderBy('price')
            ->get();

        $stats = [
            'total_tenants' => $tenants->count(),
            'active_tenants' => $tenants->where('is_active', true)->count(),
            'advance_tenants' => $tenants->filter(fn (Tenant $t) => $t->plan?->code === 'ADVANCE')->count(),
            'pro_tenants' => $tenants->filter(fn (Tenant $t) => $t->plan?->code === 'PRO')->count(),
            'basic_tenants' => $tenants->filter(fn (Tenant $t) => $t->plan?->code === 'BASIC')->count(),
        ];

        return view('superadmin.dashboard', compact('tenants', 'plans', 'stats'));
    }

    public function storeTenant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subdomain' => ['required', 'alpha_dash', 'max:50', 'unique:tenants,slug'],
            'plan' => ['required', 'in:BASIC,PRO,ADVANCE'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:8'],
            'owner_pin' => ['required', 'digits:6'],
        ]);

        $plan = SubscriptionPlan::where('code', $data['plan'])->firstOrFail();

        DB::transaction(function () use ($data, $plan) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                'slug' => Str::lower($data['subdomain']),
                'owner_name' => $data['owner_name'],
                'owner_email' => $data['owner_email'],
                'plan_id' => $plan->id,
                'subscription_status' => 'active',
                'subscription_ends_at' => now()->addDays((int) $data['duration_days']),
                'is_active' => true,
            ]);

            User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make($data['owner_password']),
                'pin_hash' => Hash::make($data['owner_pin']),
                'role' => 'owner',
                'is_active' => true,
            ]);
        });

        return back()->with('success', 'Tenant kafe dan akun Owner berhasil dibuat.');
    }

    public function updateSubscription(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'in:BASIC,PRO,ADVANCE'],
            'extend_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'is_active' => ['required', 'boolean'],
        ]);

        $plan = SubscriptionPlan::where('code', $data['plan'])->firstOrFail();

        $baseDate = $tenant->subscription_ends_at && $tenant->subscription_ends_at->isFuture()
            ? $tenant->subscription_ends_at
            : now();

        $tenant->update([
            'plan_id' => $plan->id,
            'subscription_status' => (bool) $data['is_active'] ? 'active' : 'suspended',
            'subscription_ends_at' => ! empty($data['extend_days'])
                ? $baseDate->copy()->addDays((int) $data['extend_days'])
                : $tenant->subscription_ends_at,
            'is_active' => (bool) $data['is_active'],
        ]);

        return back()->with('success', "Langganan {$tenant->name} berhasil diperbarui.");
    }

    public function updateTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subdomain' => ['required', 'alpha_dash', 'max:50', 'unique:tenants,slug,' . $tenant->id],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:150'],
        ]);

        $tenant->update([
            'name' => $data['name'],
            'slug' => Str::lower($data['subdomain']),
            'owner_name' => $data['owner_name'],
            'owner_email' => $data['owner_email'],
        ]);

        return back()->with('success', "Data tenant {$tenant->name} berhasil diperbarui.");
    }

    public function destroyTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'confirm_name' => ['required', 'string'],
        ]);

        if (Str::lower(trim($data['confirm_name'])) !== Str::lower($tenant->name)) {
            return back()->withErrors(['confirm_name' => 'Nama tenant tidak cocok. Penghapusan dibatalkan.']);
        }

        $name = $tenant->name;

        DB::transaction(function () use ($tenant) {
            $tenant->delete();
        });

        return back()->with('success', "Tenant {$name} beserta seluruh datanya berhasil dihapus.");
    }

    public function updatePlanPrice(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = ['price' => $data['price']];
        if ($request->has('is_active')) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        $plan->update($payload);

        return back()->with('success', "Harga paket {$plan->code} berhasil diperbarui.");
    }
}
