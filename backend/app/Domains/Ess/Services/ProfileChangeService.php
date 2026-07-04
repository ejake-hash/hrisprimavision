<?php

namespace App\Domains\Ess\Services;

use App\Domains\Core\Models\Employee;
use App\Domains\Ess\Models\ProfileChangeRequest;
use RuntimeException;

/**
 * Self-service profile change workflow (FR-ESS-4): an employee proposes edits to their own contact
 * fields; HR approval applies them to the employee record. Only whitelisted, non-identity fields
 * are ever accepted — NIK/NPWP/salary are out of scope and must be changed by HR directly.
 */
class ProfileChangeService
{
    /** Contact fields an employee may request to change themselves. */
    public const ALLOWED_FIELDS = ['phone', 'email', 'address'];

    public function request(int $employeeId, array $changes, ?int $userId): ProfileChangeRequest
    {
        $clean = array_intersect_key($changes, array_flip(self::ALLOWED_FIELDS));
        $clean = array_filter($clean, fn ($v) => $v !== null && $v !== '');

        if ($clean === []) {
            throw new RuntimeException('Tidak ada perubahan valid untuk diajukan.');
        }

        return ProfileChangeRequest::create([
            'employee_id' => $employeeId,
            'requested_by' => $userId,
            'changes' => $clean,
            'status' => 'pending',
        ]);
    }

    public function approve(ProfileChangeRequest $request, int $userId, ?string $note = null): ProfileChangeRequest
    {
        $this->guardPending($request);

        $employee = Employee::findOrFail($request->employee_id);
        $applied = array_intersect_key($request->changes, array_flip(self::ALLOWED_FIELDS));
        $employee->fill($applied)->save();

        $request->update(['status' => 'approved', 'acted_by' => $userId, 'acted_at' => now(), 'note' => $note]);

        return $request->refresh();
    }

    public function reject(ProfileChangeRequest $request, int $userId, ?string $note = null): ProfileChangeRequest
    {
        $this->guardPending($request);
        $request->update(['status' => 'rejected', 'acted_by' => $userId, 'acted_at' => now(), 'note' => $note]);

        return $request->refresh();
    }

    private function guardPending(ProfileChangeRequest $request): void
    {
        if ($request->status !== 'pending') {
            throw new RuntimeException("Pengajuan berstatus {$request->status}, tidak bisa diproses.");
        }
    }
}
