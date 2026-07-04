<?php

namespace App\Domains\Warehouse\Services;

use App\Domains\Warehouse\Models\Item;
use App\Domains\Warehouse\Models\ItemRequest;
use App\Domains\Warehouse\Models\PurchaseOrder;
use App\Domains\Warehouse\Models\PurchaseOrderLine;
use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\StockMovement;
use App\Domains\Warehouse\Models\Warehouse;
use Carbon\CarbonInterface;

/**
 * Read-only analytics for the Gudang Umum dashboard (M12 Fase 7): inventory
 * valuation at average cost, low-stock alerts, and stock-mutation reporting.
 * Tenant scoping is automatic (FORCE RLS) — every query below is already
 * limited to the caller's tenant.
 */
class WarehouseReportService
{
    /** KPI summary + low-stock list + top-value list for the dashboard landing. */
    public function overview(): array
    {
        $onHand = $this->onHandByItem();
        $avgCost = $this->avgCostByItem();
        $items = Item::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'unit', 'min_stock']);

        $lowStock = [];
        $valuation = [];
        $totalValue = 0.0;

        foreach ($items as $item) {
            $qty = (float) ($onHand[$item->id] ?? 0);
            $cost = (float) ($avgCost[$item->id] ?? 0);
            $value = $qty * $cost;
            $totalValue += $value;

            if ((float) $item->min_stock > 0 && $qty < (float) $item->min_stock) {
                $lowStock[] = [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'unit' => $item->unit,
                    'on_hand' => $qty,
                    'min_stock' => (float) $item->min_stock,
                    'shortfall' => (float) $item->min_stock - $qty,
                ];
            }

            if ($qty > 0) {
                $valuation[] = [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'unit' => $item->unit,
                    'on_hand' => $qty,
                    'avg_cost' => $cost,
                    'value' => $value,
                ];
            }
        }

        usort($valuation, fn ($a, $b) => $b['value'] <=> $a['value']);

        return [
            'summary' => [
                'total_items' => $items->count(),
                'total_warehouses' => Warehouse::query()->where('is_active', true)->count(),
                'inventory_value' => round($totalValue, 2),
                'low_stock_count' => count($lowStock),
                'pending_purchase_orders' => PurchaseOrder::query()
                    ->whereIn('status', [PurchaseOrder::STATUS_SUBMITTED, PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
                    ->count(),
                'pending_requests' => ItemRequest::query()
                    ->whereIn('status', [ItemRequest::STATUS_SUBMITTED, ItemRequest::STATUS_APPROVED, ItemRequest::STATUS_PARTIALLY_ISSUED])
                    ->count(),
            ],
            'low_stock' => $lowStock,
            'top_value' => array_slice($valuation, 0, 10),
        ];
    }

    /** Stock-movement totals per type within [$from, $to], plus the recent ledger tail. */
    public function mutations(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = StockMovement::query()
            ->whereBetween('moved_at', [$from, $to])
            ->selectRaw('type, SUM(quantity) as qty, COUNT(*) as cnt')
            ->groupBy('type')
            ->get();

        $byType = [];
        foreach (['in', 'out', 'transfer', 'adjust'] as $type) {
            $row = $rows->firstWhere('type', $type);
            $byType[$type] = [
                'quantity' => (float) ($row->qty ?? 0),
                'count' => (int) ($row->cnt ?? 0),
            ];
        }

        $recent = StockMovement::with(['item:id,code,name,unit', 'warehouse:id,code,name'])
            ->whereBetween('moved_at', [$from, $to])
            ->orderByDesc('moved_at')
            ->limit(20)
            ->get();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'by_type' => $byType,
            'recent' => $recent->map(fn (StockMovement $m) => [
                'id' => $m->id,
                'type' => $m->type,
                'quantity' => (float) $m->quantity,
                'moved_at' => $m->moved_at?->toIso8601String(),
                'note' => $m->note,
                'item' => $m->item ? ['code' => $m->item->code, 'name' => $m->item->name, 'unit' => $m->item->unit] : null,
                'warehouse' => $m->warehouse ? ['code' => $m->warehouse->code, 'name' => $m->warehouse->name] : null,
            ])->all(),
        ];
    }

    /** item_id => total on-hand across all warehouses. */
    private function onHandByItem(): array
    {
        return StockLevel::query()
            ->selectRaw('item_id, SUM(quantity) as qty')
            ->groupBy('item_id')
            ->pluck('qty', 'item_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /**
     * item_id => weighted-average unit cost, derived from received purchase-order lines
     * (weighted by received quantity). Items never purchased have no entry (cost 0).
     */
    private function avgCostByItem(): array
    {
        return PurchaseOrderLine::query()
            ->where('received_quantity', '>', 0)
            ->selectRaw('item_id, SUM(unit_price * received_quantity) as tot, SUM(received_quantity) as q')
            ->groupBy('item_id')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->item_id => (float) $r->q > 0 ? (float) $r->tot / (float) $r->q : 0.0])
            ->all();
    }
}
