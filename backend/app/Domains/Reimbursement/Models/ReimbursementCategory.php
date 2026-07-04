<?php

namespace App\Domains\Reimbursement\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Reimbursement category (FR-RB). */
class ReimbursementCategory extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'requires_receipt' => 'boolean',
            'taxable' => 'boolean',
            'max_amount' => 'decimal:2',
            'active' => 'boolean',
        ];
    }
}
