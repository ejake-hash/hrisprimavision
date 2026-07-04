<?php

namespace App\Domains\Learning\Http\Controllers;

use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Enrollment;
use App\Domains\Learning\Services\LearningService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function __construct(private readonly LearningService $service) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('learning.view'), 403);
        $user = $request->user();

        $query = Enrollment::with(['course:id,title,is_mandatory', 'employee:id,employee_number,full_name']);
        if (! $user->can('learning.manage')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        } elseif ($employeeId = $request->query('employee_id')) {
            $query->where('employee_id', $employeeId);
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('learning.view'), 403);
        $user = $request->user();

        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('tenant_id', $user->tenant_id)],
            'employee_id' => ['nullable', 'integer'],
        ]);

        $employeeId = ($data['employee_id'] ?? null) && $user->can('learning.manage')
            ? $data['employee_id']
            : $user->employee_id;
        abort_if($employeeId === null, 422, 'Akun tidak tertaut ke data karyawan.');

        $enrollment = $this->service->enroll(Course::findOrFail($data['course_id']), $employeeId);

        return response()->json(['data' => $enrollment->load('course:id,title')], 201);
    }

    public function progress(Request $request, Enrollment $enrollment): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('learning.manage') || $enrollment->employee_id === $user->employee_id, 403);

        $progress = $request->validate(['progress' => ['required', 'numeric', 'min:0', 'max:100']])['progress'];

        return response()->json(['data' => $this->service->updateProgress($enrollment, (float) $progress)]);
    }
}
