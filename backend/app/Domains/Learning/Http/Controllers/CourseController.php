<?php

namespace App\Domains\Learning\Http\Controllers;

use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Lesson;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('learning.view'), 403);

        return response()->json(['data' => Course::with('lessons')->withCount('enrollments')->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('learning.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_mandatory' => ['boolean'],
        ]);

        return response()->json(['data' => Course::create($data)], 201);
    }

    public function addLesson(Request $request, Course $course): JsonResponse
    {
        abort_unless($request->user()->can('learning.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content_type' => ['nullable', 'string', 'max:32'],
            'content_path' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $lesson = Lesson::create([...$data, 'course_id' => $course->id]);

        return response()->json(['data' => $lesson], 201);
    }
}
