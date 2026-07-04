<?php

namespace App\Domains\Recruitment\Http\Controllers;

use App\Domains\Recruitment\Models\Application;
use App\Domains\Recruitment\Models\Candidate;
use App\Domains\Recruitment\Models\Interview;
use App\Domains\Recruitment\Models\JobVacancy;
use App\Domains\Recruitment\Services\RecruitmentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function __construct(private readonly RecruitmentService $service) {}

    /** Pipeline for one vacancy, grouped by stage (kanban board). */
    public function index(Request $request, JobVacancy $vacancy): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.view'), 403);

        $apps = Application::with(['candidate:id,full_name,email,phone', 'interviews'])
            ->where('vacancy_id', $vacancy->id)
            ->orderByDesc('id')->get();

        return response()->json([
            'data' => $apps,
            'board' => collect(Application::STAGES)->mapWithKeys(fn ($s) => [$s => $apps->where('stage', $s)->values()]),
        ]);
    }

    public function store(Request $request, JobVacancy $vacancy): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $candidateId = $request->validate([
            'candidate_id' => ['required', 'integer', Rule::exists('candidates', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'source' => ['nullable', 'string', 'max:64'],
        ])['candidate_id'];

        try {
            $app = $this->service->apply($vacancy, Candidate::findOrFail($candidateId), $request->input('source'));
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $app->load('candidate:id,full_name,email')], 201);
    }

    public function move(Request $request, Application $application): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $data = $request->validate([
            'stage' => ['required', Rule::in(Application::STAGES)],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $app = $this->service->moveStage($application, $data['stage'], isset($data['score']) ? (float) $data['score'] : null);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $app]);
    }

    public function hire(Request $request, Application $application): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $data = $request->validate([
            'employee_number' => ['required', 'string', 'max:64'],
            'join_date' => ['required', 'date'],
            'position_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'employment_status' => ['nullable', 'string', 'max:32'],
        ]);

        try {
            $employee = $this->service->hire($application, $data);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => ['application' => $application->refresh(), 'employee_id' => $employee->id]], 201);
    }

    public function scheduleInterview(Request $request, Application $application): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'interviewer_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $interview = Interview::create([
            'application_id' => $application->id,
            'scheduled_at' => $data['scheduled_at'],
            'interviewer_id' => $data['interviewer_id'] ?? null,
            'note' => $data['note'] ?? null,
            'result' => 'pending',
        ]);

        return response()->json(['data' => $interview], 201);
    }
}
