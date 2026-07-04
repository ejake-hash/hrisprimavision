<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\StoreSupplierRequest;
use App\Domains\Warehouse\Http\Requests\UpdateSupplierRequest;
use App\Domains\Warehouse\Http\Resources\SupplierResource;
use App\Domains\Warehouse\Models\Supplier;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SupplierController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return SupplierResource::collection(Supplier::orderBy('code')->get());
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::create($request->validated());

        return (new SupplierResource($supplier))->response()->setStatusCode(201);
    }

    public function show(Request $request, Supplier $supplier): SupplierResource
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return new SupplierResource($supplier);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): SupplierResource
    {
        $supplier->update($request->validated());

        return new SupplierResource($supplier);
    }

    public function destroy(Request $request, Supplier $supplier): Response
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);

        $supplier->delete();

        return response()->noContent();
    }
}
