<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\StoreItemCategoryRequest;
use App\Domains\Warehouse\Http\Requests\UpdateItemCategoryRequest;
use App\Domains\Warehouse\Http\Resources\ItemCategoryResource;
use App\Domains\Warehouse\Models\ItemCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ItemCategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return ItemCategoryResource::collection(ItemCategory::orderBy('code')->get());
    }

    public function store(StoreItemCategoryRequest $request): JsonResponse
    {
        $category = ItemCategory::create($request->validated());

        return (new ItemCategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Request $request, ItemCategory $category): ItemCategoryResource
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return new ItemCategoryResource($category);
    }

    public function update(UpdateItemCategoryRequest $request, ItemCategory $category): ItemCategoryResource
    {
        $category->update($request->validated());

        return new ItemCategoryResource($category);
    }

    public function destroy(Request $request, ItemCategory $category): Response
    {
        abort_unless($request->user()->can('warehouse.manage'), 403);

        $category->delete();

        return response()->noContent();
    }
}
