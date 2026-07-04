<?php

namespace App\Domains\Engagement\Http\Controllers;

use App\Domains\Engagement\Models\DocumentSignature;
use App\Domains\Ess\Services\Notifier;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** E-signature requests (FR-ENG-1): HR requests a signature; the employee signs (typed name). */
class SignatureController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('engagement.view'), 403);
        $user = $request->user();

        $query = DocumentSignature::with('employee:id,employee_number,full_name');
        if (! $user->can('engagement.manage')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('engagement.manage'), 403);

        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'title' => ['required', 'string', 'max:255'],
            'document_path' => ['nullable', 'string', 'max:255'],
        ]);

        $signature = DocumentSignature::create([
            'employee_id' => $data['employee_id'],
            'title' => $data['title'],
            'document_path' => $data['document_path'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $this->notifier->toEmployee($data['employee_id'], 'signature.requested', 'Dokumen menunggu tanda tangan',
            $signature->title, ['signature_id' => $signature->id, 'url' => '/engagement']);

        return response()->json(['data' => $signature->load('employee:id,employee_number,full_name')], 201);
    }

    public function sign(Request $request, DocumentSignature $documentSignature): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->employee_id === $documentSignature->employee_id || $user->can('engagement.manage'), 403);
        abort_unless($documentSignature->status === 'pending', 422, 'Dokumen sudah diproses.');

        $signerName = $request->validate(['signer_name' => ['required', 'string', 'max:255']])['signer_name'];
        $documentSignature->update(['status' => 'signed', 'signer_name' => $signerName, 'signed_at' => now()]);

        return response()->json(['data' => $documentSignature->refresh()]);
    }

    public function decline(Request $request, DocumentSignature $documentSignature): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->employee_id === $documentSignature->employee_id || $user->can('engagement.manage'), 403);
        abort_unless($documentSignature->status === 'pending', 422, 'Dokumen sudah diproses.');

        $documentSignature->update(['status' => 'declined']);

        return response()->json(['data' => $documentSignature->refresh()]);
    }
}
