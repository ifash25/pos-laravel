<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    private ?Tenant $tenant = null;

    private ?int $tenantId = null;

    public function setTenant(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->tenantId = $tenant?->id;
    }

    public function setTenantId(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
        if ($this->tenant && $this->tenant->id !== $tenantId) {
            $this->tenant = null;
        }
    }

    public function tenant(): ?Tenant
    {
        if ($this->tenant === null && $this->tenantId !== null) {
            $this->tenant = Tenant::with('plan')->find($this->tenantId);
        }

        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function check(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->tenantId = null;
    }
}
