<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Http\Requests\ApproveItemRequestRequest;
use App\Domains\Warehouse\Http\Requests\IssueItemRequestRequest;
use App\Domains\Warehouse\Http\Requests\StoreItemRequestRequest;
use App\Domains\Warehouse\Http\Requests\UpdateItemRequestRequest;
use App\Domains\Warehouse\Http\Resources\ItemRequestResource;
use App\Domains\Warehouse\Models\ItemRequest;
use App\Domains\Warehouse\Services\ItemRequestService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RuntimeException;

class ItemRequestController extends Controller
{
    public function __construct(private readonly ItemRequestService $service) {}

    /** Item requests, newest first. Requesters see only their own; approvers/issuers see all. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_unless($this->canReview($user) || $user->can('warehouse.request'), 403);

        $query = ItemRequest::with(['warehouse:id,code,name']);

        if (! $this->canReview($user)) {
            $query->where('requester_id', $user->id);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return ItemRequestResource::collection($query->orderByDesc('id')->paginate(25));
    }

    public function show(Request $request, ItemRequest $itemRequest): ItemRequestResource
    {
        $this->authorizeView($request, $itemRequest);

        return new ItemRequestResource($itemRequest->load(['warehouse', 'lines.item:id,code,name,unit']));
    }

    public function store(StoreItemRequestRequest $request): JsonResponse
    {
        $itemRequest = $this->service->create($request->validated());

        return (new ItemRequestResource($itemRequest->load(['warehouse', 'lines.item:id,code,name,unit'])))
            ->response()->setStatusCode(201);
    }

    public function update(UpdateItemRequestRequest $request, ItemRequest $itemRequest): ItemRequestResource
    {
        $this->authorizeOwner($request, $itemRequest);
        $itemRequest = $this->guard(fn () => $this->service->update($itemRequest, $request->validated()));

        return new ItemRequestResource($itemRequest->load(['warehouse', 'lines.item:id,code,name,unit']));
    }

    public function destroy(Request $request, ItemRequest $itemRequest): JsonResponse
    {
        $this->authorizeOwner($request, $itemRequest);
        abort_unless($itemRequest->status === ItemRequest::STATUS_DRAFT, 422, 'Hanya permintaan draft yang dapat dihapus.');

        $itemRequest->lines()->delete();
        $itemRequest->delete();

        return response()->json(['message' => 'Permintaan dihapus.']);
    }

    public function submit(Request $request, ItemRequest $itemRequest): ItemRequestResource
    {
        $this->authorizeOwner($request, $itemRequest);

        return $this->resource($this->guard(fn () => $this->service->submit($itemRequest)));
    }

    public function approve(ApproveItemRequestRequest $request, ItemRequest $itemRequest): ItemRequestResource
    {
        return $this->resource($this->guard(fn () => $this->service->approve($itemRequest, $request->validated('note'))));
    }

    public function reject(ApproveItemRequestRequest $request, ItemRequest $itemRequest): ItemRequestResource
    {
        return $this->resource($this->guard(fn () => $this->service->reject($itemRequest, $request->validated('note'))));
    }

    public function cancel(Request $request, ItemRequest $itemRequest): ItemRequestResource
    {
        // Owner may cancel their own; reviewers may cancel any.
        $this->authorizeOwner($request, $itemRequest);

        return $this->resource($this->guard(fn () => $this->service->cancel($itemRequest)));
    }

    public function issue(IssueItemRequestRequest $request, ItemRequest $itemRequest): ItemRequestResource
    {
        $itemRequest = $this->guard(fn () => $this->service->issue($itemRequest, $request->validated('issues')));

        return new ItemRequestResource($itemRequest->load(['warehouse', 'lines.item:id,code,name,unit']));
    }

    /** True for users who can approve or issue (they see every request in the tenant). */
    private function canReview($user): bool
    {
        return $user->can('warehouse.approve') || $user->can('warehouse.manage');
    }

    private function authorizeView(Request $request, ItemRequest $itemRequest): void
    {
        $user = $request->user();
        abort_unless($this->canReview($user) || $itemRequest->requester_id === $user->id, 403);
    }

    /** Owner or a reviewer may act; a plain requester may only touch their own. */
    private function authorizeOwner(Request $request, ItemRequest $itemRequest): void
    {
        $user = $request->user();
        abort_unless(
            $itemRequest->requester_id === $user->id || $this->canReview($user),
            403,
        );
    }

    /** Run a service action, mapping domain rule violations to 422. */
    private function guard(callable $fn): ItemRequest
    {
        try {
            return $fn();
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }
    }

    private function resource(ItemRequest $itemRequest): ItemRequestResource
    {
        return new ItemRequestResource($itemRequest->load(['warehouse:id,code,name']));
    }
}
