<?php

namespace App\Domains\Warehouse\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Procurement purchase order (Gudang Umum Fase 5). Lifecycle:
 * draft → submitted → approved → (partially_received) → received.
 * A submitted/approved PO can be rejected or cancelled. Receiving posts `in`
 * stock movements via StockService referencing this PO.
 */
class PurchaseOrder extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'expected_date' => 'date',
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** True once every line has been fully received. */
    public function isFullyReceived(): bool
    {
        return $this->lines->every(fn (PurchaseOrderLine $l) => (float) $l->received_quantity >= (float) $l->quantity);
    }
}
