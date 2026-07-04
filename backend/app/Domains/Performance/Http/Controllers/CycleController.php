<?php

namespace App\Domains\Performance\Http\Controllers;

use App\Domains\Performance\Models\ReviewCycle;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CycleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('performance.view'), 403);

        return response()->json(['data' => ReviewCycle::withCount('goals', 'reviews')->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('performance.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['annual', 'quarterly', 'project'])],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
        ]);

        return response()->json(['data' => ReviewCycle::create($data)], 201);
    }

    public function update(Request $request, ReviewCycle $cycle): JsonResponse
    {
        abort_unless($request->user()->can('performance.manage'), 403);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'closed'])],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
        ]);
        $cycle->update($data);

        return response()->json(['data' => $cycle->refresh()]);
    }
}
