<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\StockOpnameRequest;
use App\Domains\Warehouse\Http\Requests\StoreStockMovementRequest;
use App\Domains\Warehouse\Http\Requests\TransferStockRequest;
use App\Domains\Warehouse\Http\Resources\StockLevelResource;
use App\Domains\Warehouse\Http\Resources\StockMovementResource;
use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\StockMovement;
use App\Domains\Warehouse\Services\StockService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    /** Current on-hand per (item, warehouse), optionally filtered. */
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        $query = StockLevel::with(['item:id,code,name,unit', 'warehouse:id,code,name']);

        if ($warehouseId = $request->query('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }
        if ($itemId = $request->query('item_id')) {
            $query->where('item_id', $itemId);
        }

        return StockLevelResource::collection($query->orderBy('item_id')->get());
    }

    /** Signed stock ledger, newest first, optionally filtered. */
    public function movements(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        $query = StockMovement::with(['item:id,code,name,unit', 'warehouse:id,code,name']);

        if ($itemId = $request->query('item_id')) {
            $query->where('item_id', $itemId);
        }
        if ($warehouseId = $request->query('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }

        return StockMovementResource::collection($query->orderByDesc('moved_at')->paginate(50));
    }

    /** Record a manual receipt (`in`) or issue (`out`). Oversell surfaces as 422. */
    public function storeMovement(StoreStockMovementRequest $request): JsonResponse
    {
        $data = $request->validated();
        $signed = $data['type'] === 'in' ? (float) $data['quantity'] : -(float) $data['quantity'];

        try {
            $movement = $this->stock->apply($data['item_id'], $data['warehouse_id'], $data['type'], $signed, ['note' => $data['note'] ?? null]);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return (new StockMovementResource($movement))->response()->setStatusCode(201);
    }

    /** Move stock between two warehouses. Insufficient source stock surfaces as 422. */
    public function transfer(TransferStockRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $this->stock->transfer($data['item_id'], $data['from_warehouse_id'], $data['to_warehouse_id'], (float) $data['quantity'], ['note' => $data['note'] ?? null]);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['message' => 'Transfer stok berhasil.']);
    }

    /** Reconcile a physical count. Returns the recorded `adjust` movement (null if unchanged). */
    public function opname(StockOpnameRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $movement = $this->stock->opname($data['item_id'], $data['warehouse_id'], (float) $data['counted_quantity'], ['note' => $data['note'] ?? null]);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json([
            'message' => 'Stock opname berhasil.',
            'adjustment' => $movement ? new StockMovementResource($movement) : null,
        ]);
    }
}
