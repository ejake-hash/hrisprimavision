<?php

namespace App\Domains\Reimbursement\Http\Controllers;

use App\Domains\Reimbursement\Http\Resources\ReimbursementCategoryResource;
use App\Domains\Reimbursement\Models\ReimbursementCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ReimbursementCategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('reimbursement.request') || $request->user()->can('reimbursement.configure'), 403);

        return ReimbursementCategoryResource::collection(ReimbursementCategory::orderBy('code')->get());
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('reimbursement.configure'), 403);
        $data = $this->validated($request);

        $category = ReimbursementCategory::create($data);

        return (new ReimbursementCategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(Request $request, ReimbursementCategory $reimbursementCategory): ReimbursementCategoryResource
    {
        abort_unless($request->user()->can('reimbursement.configure'), 403);

        $reimbursementCategory->update($this->validated($request, $reimbursementCategory->id));

        return new ReimbursementCategoryResource($reimbursementCategory);
    }

    public function destroy(Request $request, ReimbursementCategory $reimbursementCategory): Response
    {
        abort_unless($request->user()->can('reimbursement.configure'), 403);
        $reimbursementCategory->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('reimbursement_categories', 'code')->where('tenant_id', $request->user()->tenant_id)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:255'],
            'requires_receipt' => ['boolean'],
            'taxable' => ['boolean'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ]);
    }
}
