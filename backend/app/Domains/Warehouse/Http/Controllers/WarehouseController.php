<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\StoreWarehouseRequest;
use App\Domains\Warehouse\Http\Requests\UpdateWarehouseRequest;
use App\Domains\Warehouse\Http\Resources\WarehouseResource;
use App\Domains\Warehouse\Models\Warehouse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WarehouseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return WarehouseResource::collection(Warehouse::orderBy('code')->get());
    }

    public function store(StoreWarehouseRequest $request): JsonResponse
    {
        $warehouse = Warehouse::create($request->validated());

        return (new WarehouseResource($warehouse))->response()->setStatusCode(201);
    }

    public function show(Request $request, Warehouse $warehouse): WarehouseResource
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return new WarehouseResource($warehouse);
    }

    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse): WarehouseResource
    {
        $warehouse->update($request->validated());

        return new WarehouseResource($warehouse);
    }

    public function destroy(Request $request, Warehouse $warehouse): Response
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);

        $warehouse->delete();

        return response()->noContent();
    }
}
