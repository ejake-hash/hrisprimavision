<?php

namespace App\Domains\Warehouse\Services;

use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Stock ledger for Gudang Umum (M13). Every quantity change flows through `apply()`: it mutates the
 * per-(item, warehouse) StockLevel and records a signed StockMovement in one transaction. A resulting
 * negative level is rejected (also backed by a DB CHECK as a last line of defence). Tenant scoping is
 * automatic (BelongsToTenant + FORCE RLS) — never filter on tenant here.
 */
class StockService
{
    /**
     * Apply a signed quantity delta to one (item, warehouse) stock level and record the movement.
     *
     * @param  array{type?: ?string, id?: ?int, note?: ?string}  $ref
     */
    public function apply(int $itemId, int $warehouseId, string $type, float $signedQty, array $ref = []): StockMovement
    {
        return DB::transaction(function () use ($itemId, $warehouseId, $type, $signedQty, $ref) {
            $level = StockLevel::firstOrCreate(
                ['item_id' => $itemId, 'warehouse_id' => $warehouseId],
                ['quantity' => 0],
            );

            $new = (float) $level->quantity + $signedQty;
            if ($new < 0) {
                throw new RuntimeException('Stok tidak mencukupi.');
            }

            $level->update(['quantity' => $new]);

            return StockMovement::create([
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'type' => $type,
                'quantity' => $signedQty,
                'ref_type' => $ref['type'] ?? null,
                'ref_id' => $ref['id'] ?? null,
                'note' => $ref['note'] ?? null,
                'moved_at' => now(),
                'created_by' => auth()->id(),
            ]);
        });
    }

    /** Move `$qty` of an item between warehouses as two signed movements in one transaction. */
    public function transfer(int $itemId, int $fromWh, int $toWh, float $qty, array $ref = []): void
    {
        DB::transaction(function () use ($itemId, $fromWh, $toWh, $qty, $ref) {
            $this->apply($itemId, $fromWh, 'transfer', -$qty, $ref);
            $this->apply($itemId, $toWh, 'transfer', $qty, $ref);
        });
    }

    /** Reconcile a physical count (stock opname): record the delta as an `adjust`, or nothing if unchanged. */
    public function opname(int $itemId, int $warehouseId, float $counted, array $ref = []): ?StockMovement
    {
        $level = StockLevel::firstOrCreate(
            ['item_id' => $itemId, 'warehouse_id' => $warehouseId],
            ['quantity' => 0],
        );

        $delta = $counted - (float) $level->quantity;
        if ($delta === 0.0) {
            return null;
        }

        return $this->apply($itemId, $warehouseId, 'adjust', $delta, $ref);
    }
}
