<?php

namespace App\Domains\Recruitment\Http\Controllers;

use App\Domains\Recruitment\Models\Candidate;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.view'), 403);

        return response()->json(['data' => Candidate::orderByDesc('id')->paginate(50)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('recruitment.manage'), 403);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'resume_path' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:64'],
        ]);

        return response()->json(['data' => Candidate::create($data)], 201);
    }
}
