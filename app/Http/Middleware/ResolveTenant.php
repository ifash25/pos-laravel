<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            if ($user->isSuperadmin()) {
                $impersonatedId = $request->session()->get('impersonate_tenant_id');
                if ($impersonatedId) {
                    $this->tenantContext->setTenantId((int) $impersonatedId);
                } else {
                    $this->tenantContext->clear();
                }
            } elseif ($user->tenant_id) {
                $this->tenantContext->setTenantId((int) $user->tenant_id);
            }
        } elseif ($slug = $request->route('tenant_slug') ?? $request->header('X-Tenant-Slug')) {
            $tenant = Tenant::where('slug', $slug)->where('is_active', true)->first();
            if ($tenant) {
                $this->tenantContext->setTenant($tenant);
            }
        }

        return $next($request);
    }
}
