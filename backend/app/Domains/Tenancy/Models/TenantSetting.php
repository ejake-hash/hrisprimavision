<?php

namespace App\Domains\Tenancy\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use App\Domains\Tenancy\Support\Settings;
use Illuminate\Database\Eloquent\Model;

/**
 * A single per-tenant configuration entry (key → jsonb value). Prefer reading
 * through the {@see Settings} service (config defaults + per-request cache)
 * rather than querying this model directly. Cache is invalidated on write.
 */
class TenantSetting extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $flush = fn (TenantSetting $s) => app(Settings::class)->flushTenant($s->tenant_id);

        static::saved($flush);
        static::deleted($flush);
    }
}
