<?php

namespace App\Domains\Recruitment\Http\Controllers;

use App\Domains\Recruitment\Models\JobVacancy;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VacancyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.view'), 403);

        $query = JobVacancy::withCount('applications')->with('position:id,title');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $data = $this->validateData($request);
        $vacancy = JobVacancy::create($data);

        return response()->json(['data' => $vacancy], 201);
    }

    public function update(Request $request, JobVacancy $vacancy): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $vacancy->update($this->validateData($request, $vacancy));

        return response()->json(['data' => $vacancy->refresh()]);
    }

    public function destroy(Request $request, JobVacancy $vacancy): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $vacancy->delete();

        return response()->json(status: 204);
    }

    private function validateData(Request $request, ?JobVacancy $vacancy = null): array
    {
        return $request->validate([
            'title' => [$vacancy ? 'sometimes' : 'required', 'string', 'max:255'],
            'position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'description' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'openings' => ['nullable', 'integer', 'min:1'],
            'employment_type' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', Rule::in(['draft', 'open', 'closed'])],
            'posted_channels' => ['nullable', 'array'],
        ]);
    }
}
