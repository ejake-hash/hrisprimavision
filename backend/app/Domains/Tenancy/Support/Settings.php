<?php

namespace App\Domains\Tenancy\Support;

use App\Domains\Tenancy\Context\TenantContext;
use App\Domains\Tenancy\Models\TenantSetting;

/**
 * Per-tenant configuration accessor — the read/write face of the tenant_settings
 * backbone. Resolution order for get(): stored tenant row → explicit $default arg
 * → platform default from config/tenant-settings.php → null.
 *
 * Registered as a singleton so the loaded map is cached per tenant for the request;
 * writes (and any TenantSetting save/delete) flush that tenant's cache.
 */
class Settings
{
    /** @var array<int, array<string, mixed>> tenant_id → (key → value) */
    private array $cache = [];

    public function __construct(private readonly TenantContext $context) {}

    /**
     * Read a setting for the current tenant. Returns $default when the caller
     * passes one; otherwise falls back to the config default, then null.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $values = $this->load();

        if (array_key_exists($key, $values)) {
            return $values[$key];
        }

        if ($default !== null) {
            return $default;
        }

        return $this->configDefault($key);
    }

    /** Persist a setting for the current tenant (upsert by key). */
    public function set(string $key, mixed $value): TenantSetting
    {
        $tenantId = $this->context->id();

        return TenantSetting::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => $key],
            ['value' => $value],
        );
    }

    /** Read several keys at once as an associative array (key → resolved value). */
    public function getMany(array $keys): array
    {
        return array_combine($keys, array_map(fn ($k) => $this->get($k), $keys));
    }

    /** Drop the cached map for a tenant (called on write). */
    public function flushTenant(?int $tenantId): void
    {
        if ($tenantId !== null) {
            unset($this->cache[$tenantId]);
        }
    }

    /** Lazily load and cache this tenant's stored settings map. */
    private function load(): array
    {
        $tenantId = $this->context->id();

        if ($tenantId === null) {
            return [];
        }

        if (! array_key_exists($tenantId, $this->cache)) {
            $this->cache[$tenantId] = TenantSetting::query()
                ->get(['key', 'value'])
                ->pluck('value', 'key')
                ->all();
        }

        return $this->cache[$tenantId];
    }

    private function configDefault(string $key): mixed
    {
        return config('tenant-settings.defaults', [])[$key] ?? null;
    }
}
