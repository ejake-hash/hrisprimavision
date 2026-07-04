<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\ApprovePurchaseOrderRequest;
use App\Domains\Warehouse\Http\Requests\ReceivePurchaseOrderRequest;
use App\Domains\Warehouse\Http\Requests\StorePurchaseOrderRequest;
use App\Domains\Warehouse\Http\Requests\UpdatePurchaseOrderRequest;
use App\Domains\Warehouse\Http\Resources\PurchaseOrderResource;
use App\Domains\Warehouse\Models\PurchaseOrder;
use App\Domains\Warehouse\Services\ProcurementService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RuntimeException;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly ProcurementService $procurement) {}

    /** Purchase orders, newest first, optionally filtered by status. */
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        $query = PurchaseOrder::with(['supplier:id,code,name', 'warehouse:id,code,name']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        return PurchaseOrderResource::collection($query->orderByDesc('id')->paginate(25));
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return new PurchaseOrderResource(
            $purchaseOrder->load(['supplier', 'warehouse', 'lines.item:id,code,name,unit']),
        );
    }

    public function store(StorePurchaseOrderRequest $request): JsonResponse
    {
        $po = $this->procurement->create($request->validated());

        return (new PurchaseOrderResource($po->load(['supplier', 'warehouse', 'lines.item:id,code,name,unit'])))
            ->response()->setStatusCode(201);
    }

    public function update(UpdatePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        $po = $this->guard(fn () => $this->procurement->update($purchaseOrder, $request->validated()));

        return new PurchaseOrderResource($po->load(['supplier', 'warehouse', 'lines.item:id,code,name,unit']));
    }

    public function destroy(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);
        abort_unless($purchaseOrder->status === PurchaseOrder::STATUS_DRAFT, 422, 'Hanya PO draft yang dapat dihapus.');

        $purchaseOrder->lines()->delete();
        $purchaseOrder->delete();

        return response()->json(['message' => 'PO dihapus.']);
    }

    public function submit(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);

        return $this->resource($this->guard(fn () => $this->procurement->submit($purchaseOrder)));
    }

    public function approve(ApprovePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        return $this->resource($this->guard(fn () => $this->procurement->approve($purchaseOrder, $request->validated('note'))));
    }

    public function reject(ApprovePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        return $this->resource($this->guard(fn () => $this->procurement->reject($purchaseOrder, $request->validated('note'))));
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);

        return $this->resource($this->guard(fn () => $this->procurement->cancel($purchaseOrder)));
    }

    public function receive(ReceivePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        $po = $this->guard(fn () => $this->procurement->receive($purchaseOrder, $request->validated('receipts')));

        return new PurchaseOrderResource($po->load(['supplier', 'warehouse', 'lines.item:id,code,name,unit']));
    }

    /** Run a service action, mapping domain rule violations to 422. */
    private function guard(callable $fn): PurchaseOrder
    {
        try {
            return $fn();
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }
    }

    private function resource(PurchaseOrder $po): PurchaseOrderResource
    {
        return new PurchaseOrderResource($po->load(['supplier:id,code,name', 'warehouse:id,code,name']));
    }
}
