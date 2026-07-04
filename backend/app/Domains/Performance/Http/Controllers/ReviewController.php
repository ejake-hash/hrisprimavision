<?php

namespace App\Domains\Performance\Http\Controllers;

use App\Domains\Ess\Services\Notifier;
use App\Domains\Performance\Models\PerformanceReview;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Performance reviews — reviewers (performance.review) rate; employees view their own. */
class ReviewController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('performance.view'), 403);
        $user = $request->user();

        $query = PerformanceReview::with(['employee:id,employee_number,full_name', 'cycle:id,name']);
        if (! $user->can('performance.manage') && ! $user->can('performance.review')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id)->where('status', 'submitted');
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    /** Create or update a review draft for an employee+cycle. */
    public function upsert(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('performance.review') || $request->user()->can('performance.manage'), 403);
        $user = $request->user();

        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $user->tenant_id)],
            'cycle_id' => ['required', 'integer', Rule::exists('review_cycles', 'id')->where('tenant_id', $user->tenant_id)],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'box9' => ['nullable', 'string', 'max:16'],
            'comments' => ['nullable', 'string'],
        ]);

        $review = PerformanceReview::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'cycle_id' => $data['cycle_id']],
            [
                'reviewer_id' => $user->id,
                'rating' => $data['rating'] ?? null,
                'box9' => $data['box9'] ?? null,
                'comments' => $data['comments'] ?? null,
            ],
        );

        return response()->json(['data' => $review], $review->wasRecentlyCreated ? 201 : 200);
    }

    public function submit(Request $request, PerformanceReview $review): JsonResponse
    {
        abort_unless($request->user()->can('performance.review') || $request->user()->can('performance.manage'), 403);
        abort_if($review->rating === null, 422, 'Rating wajib diisi sebelum submit.');

        $review->update(['status' => 'submitted', 'submitted_at' => now()]);
        $this->notifier->toEmployee($review->employee_id, 'review.submitted', 'Hasil penilaian kinerja tersedia', null,
            ['review_id' => $review->id, 'url' => '/performance']);

        return response()->json(['data' => $review->refresh()]);
    }
}
