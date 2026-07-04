<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Models\Item;
use App\Domains\Warehouse\Models\Warehouse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lightweight active-item / active-warehouse lists for building item requests.
 * Requesters have `warehouse.request` but not `warehouse.view`, so they cannot hit
 * the full master-data endpoints — this read-only lookup fills the request form.
 */
class LookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->can('warehouse.request') || $request->user()->can('warehouse.view'),
            403,
        );

        return response()->json([
            'items' => Item::query()->where('is_active', true)
                ->orderBy('name')->get(['id', 'code', 'name', 'unit']),
            'warehouses' => Warehouse::query()->where('is_active', true)
                ->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
}
