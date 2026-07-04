<?php

namespace App\Domains\Tenancy\Context;

/**
 * Request-lifetime holder of the current tenant. Populated by SetTenantContext
 * middleware from the authenticated user only — never from client input.
 */
class TenantContext
{
    private ?int $tenantId = null;

    private bool $superAdmin = false;

    public function set(?int $tenantId, bool $superAdmin = false): void
    {
        $this->tenantId = $tenantId;
        $this->superAdmin = $superAdmin;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function isSuperAdmin(): bool
    {
        return $this->superAdmin;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->superAdmin = false;
    }

    /**
     * Run a callback as an unscoped super-admin (e.g. seeders, cross-tenant jobs),
     * restoring the previous context afterwards.
     */
    public function runAsSuperAdmin(callable $callback): mixed
    {
        $prevTenant = $this->tenantId;
        $prevSuper = $this->superAdmin;
        $this->set(null, true);

        try {
            return $callback();
        } finally {
            $this->set($prevTenant, $prevSuper);
        }
    }
}
