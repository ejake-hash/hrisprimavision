<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\StoreItemRequest;
use App\Domains\Warehouse\Http\Requests\UpdateItemRequest;
use App\Domains\Warehouse\Http\Resources\ItemResource;
use App\Domains\Warehouse\Models\Item;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ItemController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return ItemResource::collection(Item::with('category')->orderBy('code')->get());
    }

    public function store(StoreItemRequest $request): JsonResponse
    {
        $item = Item::create($request->validated());

        return (new ItemResource($item->load('category')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Item $item): ItemResource
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return new ItemResource($item->load('category'));
    }

    public function update(UpdateItemRequest $request, Item $item): ItemResource
    {
        $item->update($request->validated());

        return new ItemResource($item->load('category'));
    }

    public function destroy(Request $request, Item $item): Response
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);

        $item->delete();

        return response()->noContent();
    }
}
