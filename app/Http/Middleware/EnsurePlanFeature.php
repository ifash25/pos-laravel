<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if ($user && $user->isSuperadmin() && ! $this->tenantContext->check()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->tenant();

        if (! $tenant || ! $tenant->hasFeature($feature)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Fitur '{$feature}' tidak tersedia pada paket langganan Anda saat ini. Silakan upgrade ke Paket Advance.",
                ], 403);
            }

            return redirect()->back()->with('error', "Fitur ini memerlukan Paket Advance.");
        }

        return $next($request);
    }
}
