<?php

namespace App\Domains\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

/** Subscription plan — global (no tenant_id). */
class Plan extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'price_per_seat' => 'decimal:2',
        ];
    }
}
