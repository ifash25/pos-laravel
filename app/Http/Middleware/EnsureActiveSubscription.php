<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSuperadmin() && ! $this->tenantContext->check()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->tenant();

        if (! $tenant || ! $tenant->isSubscriptionValid()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Langganan kafe tidak aktif atau sudah berakhir. Silakan perpanjang paket Anda.',
                ], 403);
            }

            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
