<?php

namespace App\Http\Middleware;

use App\Models\TableQrCode;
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
        if ($tenant = $this->resolveFromUser($request)) {
            $this->tenantContext->setTenantId($tenant);
        } elseif ($tenant = $this->resolveFromRequest($request)) {
            $this->tenantContext->setTenant($tenant);
        }

        return $next($request);
    }

    /**
     * Resolve tenant id from an authenticated user (or superadmin impersonation).
     */
    private function resolveFromUser(Request $request): ?int
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        if ($user->isSuperadmin()) {
            $impersonatedId = $request->session()->get('impersonate_tenant_id');

            return $impersonatedId ? (int) $impersonatedId : null;
        }

        return $user->tenant_id ? (int) $user->tenant_id : null;
    }

    /**
     * Resolve a tenant from the unauthenticated request context.
     * Supports QR table tokens, explicit slug/param, header and subdomain.
     */
    private function resolveFromRequest(Request $request): ?Tenant
    {
        // 1. QR self-order token: qr/{token}
        if ($token = $request->route('token')) {
            $tenant = $this->tenantFromQrToken($token);
            if ($tenant) {
                return $tenant;
            }
        }

        // 2. Explicit slug: route param, query string or header
        $slug = $request->route('tenant_slug')
            ?? $request->query('tenant')
            ?? $request->header('X-Tenant-Slug');

        if ($slug && ($tenant = $this->tenantFromSlug($slug))) {
            return $tenant;
        }

        // 3. Subdomain: {slug}.domain.tld
        return $this->tenantFromSubdomain($request);
    }

    private function tenantFromQrToken(string $token): ?Tenant
    {
        $qr = TableQrCode::query()
            ->where('token', $token)
            ->where('is_active', true)
            ->first();

        return $qr ? Tenant::query()->where('is_active', true)->find($qr->tenant_id) : null;
    }

    private function tenantFromSlug(string $slug): ?Tenant
    {
        return Tenant::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }

    private function tenantFromSubdomain(Request $request): ?Tenant
    {
        $host = $request->getHost();
        $parts = explode('.', $host);

        // Need at least sub.domain.tld; ignore bare domain and www.
        if (count($parts) < 3 || $parts[0] === 'www') {
            return null;
        }

        return $this->tenantFromSlug($parts[0]);
    }
}
