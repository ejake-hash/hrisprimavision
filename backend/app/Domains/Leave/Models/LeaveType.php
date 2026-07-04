<?php

namespace App\Domains\Leave\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Tenant leave type (FR-LV-1). */
class LeaveType extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'default_quota_days' => 'integer',
            'paid' => 'boolean',
            'requires_approval' => 'boolean',
            'active' => 'boolean',
        ];
    }
}
