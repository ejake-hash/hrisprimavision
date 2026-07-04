<?php

namespace App\Domains\Leave\Http\Controllers;

use App\Domains\Leave\Http\Requests\StoreLeaveTypeRequest;
use App\Domains\Leave\Http\Requests\UpdateLeaveTypeRequest;
use App\Domains\Leave\Http\Resources\LeaveTypeResource;
use App\Domains\Leave\Models\LeaveType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LeaveTypeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('leave.request') || $request->user()->can('leave.configure'), 403);

        return LeaveTypeResource::collection(LeaveType::orderBy('code')->get());
    }

    public function store(StoreLeaveTypeRequest $request): JsonResponse
    {
        $type = LeaveType::create($request->validated());

        return (new LeaveTypeResource($type))->response()->setStatusCode(201);
    }

    public function update(UpdateLeaveTypeRequest $request, LeaveType $leaveType): LeaveTypeResource
    {
        $leaveType->update($request->validated());

        return new LeaveTypeResource($leaveType);
    }

    public function destroy(Request $request, LeaveType $leaveType): Response
    {
        abort_unless($request->user()->can('leave.configure'), 403);

        $leaveType->delete();

        return response()->noContent();
    }
}
