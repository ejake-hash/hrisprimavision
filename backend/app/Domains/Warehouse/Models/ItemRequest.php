<?php

namespace App\Domains\Warehouse\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Staff item request (Gudang Umum Fase 6). Lifecycle:
 * draft → submitted → approved → (partially_issued) → issued.
 * A submitted/approved request can be rejected or cancelled. Issuing posts `out`
 * stock movements via StockService from the request's warehouse.
 */
class ItemRequest extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PARTIALLY_ISSUED = 'partially_issued';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'needed_date' => 'date',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ItemRequestLine::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** True once every line has been fully issued. */
    public function isFullyIssued(): bool
    {
        return $this->lines->every(fn (ItemRequestLine $l) => (float) $l->issued_quantity >= (float) $l->quantity);
    }
}
