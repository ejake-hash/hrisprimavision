<?php

use App\Domains\Warehouse\Http\Controllers\ItemCategoryController;
use App\Domains\Warehouse\Http\Controllers\ItemController;
use App\Domains\Warehouse\Http\Controllers\ItemRequestController;
use App\Domains\Warehouse\Http\Controllers\LookupController;
use App\Domains\Warehouse\Http\Controllers\PurchaseOrderController;
use App\Domains\Warehouse\Http\Controllers\StockController;
use App\Domains\Warehouse\Http\Controllers\SupplierController;
use App\Domains\Warehouse\Http\Controllers\WarehouseController;
use App\Domains\Warehouse\Http\Controllers\WarehouseDashboardController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('warehouse')->name('warehouse.')->group(function () {
    // Dashboard / analytics (Fase 7): valuation, low-stock alerts, mutation report.
    Route::get('dashboard', [WarehouseDashboardController::class, 'overview'])->name('dashboard');
    Route::get('mutations', [WarehouseDashboardController::class, 'mutations'])->name('mutations');

    Route::apiResource('warehouses', WarehouseController::class);
    Route::apiResource('categories', ItemCategoryController::class);
    Route::apiResource('items', ItemController::class);
    Route::apiResource('suppliers', SupplierController::class);

    // Stock core: on-hand levels, signed ledger, and the write flows that move stock.
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock/movements', [StockController::class, 'movements'])->name('stock.movements');
    Route::post('stock/movements', [StockController::class, 'storeMovement'])->name('stock.store-movement');
    Route::post('stock/transfer', [StockController::class, 'transfer'])->name('stock.transfer');
    Route::post('stock/opname', [StockController::class, 'opname'])->name('stock.opname');

    // Procurement (Fase 5): purchase-order lifecycle and goods receipt.
    Route::post('purchase-orders/{purchaseOrder}/submit', [PurchaseOrderController::class, 'submit'])->name('po.submit');
    Route::post('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('po.approve');
    Route::post('purchase-orders/{purchaseOrder}/reject', [PurchaseOrderController::class, 'reject'])->name('po.reject');
    Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('po.cancel');
    Route::post('purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('po.receive');
    Route::apiResource('purchase-orders', PurchaseOrderController::class)
        ->parameters(['purchase-orders' => 'purchaseOrder']);

    // Item requests (Fase 6): staff self-service → approval → issue (OUT).
    Route::get('lookup', LookupController::class)->name('lookup');
    Route::post('item-requests/{itemRequest}/submit', [ItemRequestController::class, 'submit'])->name('ir.submit');
    Route::post('item-requests/{itemRequest}/approve', [ItemRequestController::class, 'approve'])->name('ir.approve');
    Route::post('item-requests/{itemRequest}/reject', [ItemRequestController::class, 'reject'])->name('ir.reject');
    Route::post('item-requests/{itemRequest}/cancel', [ItemRequestController::class, 'cancel'])->name('ir.cancel');
    Route::post('item-requests/{itemRequest}/issue', [ItemRequestController::class, 'issue'])->name('ir.issue');
    Route::apiResource('item-requests', ItemRequestController::class)
        ->parameters(['item-requests' => 'itemRequest']);
});
