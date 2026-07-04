<?php

namespace App\Domains\Recruitment\Services;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Services\ChecklistService;
use App\Domains\Recruitment\Models\Application;
use App\Domains\Recruitment\Models\Candidate;
use App\Domains\Recruitment\Models\JobVacancy;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * ATS pipeline (FR-ATS-4..8): apply → move through stages → hire. Hiring converts the candidate into
 * an Employee and seeds their onboarding checklist (FR-ATS-8 handoff to Core HR).
 */
class RecruitmentService
{
    public function __construct(private readonly ChecklistService $checklists) {}

    /** Attach a candidate to a vacancy (idempotent per candidate+vacancy). */
    public function apply(JobVacancy $vacancy, Candidate $candidate, ?string $source = null): Application
    {
        if ($vacancy->status !== 'open') {
            throw new RuntimeException('Lowongan tidak sedang terbuka.');
        }

        return Application::firstOrCreate(
            ['vacancy_id' => $vacancy->id, 'candidate_id' => $candidate->id],
            ['stage' => 'applied']
        );
    }

    /** Move an application to a new pipeline stage (not 'hired' — use hire()). */
    public function moveStage(Application $application, string $stage, ?float $score = null): Application
    {
        if (! in_array($stage, Application::STAGES, true)) {
            throw new RuntimeException("Tahap tidak dikenal: {$stage}.");
        }
        if ($stage === 'hired') {
            throw new RuntimeException('Gunakan proses "hire" untuk menerima kandidat.');
        }
        if ($application->stage === 'hired') {
            throw new RuntimeException('Kandidat sudah diterima, tahap tidak bisa diubah.');
        }

        $application->update(['stage' => $stage, 'score' => $score ?? $application->score]);

        return $application->refresh();
    }

    /**
     * Hire an application: create the Employee (from the candidate + provided employment data),
     * mark the application hired, and start onboarding. Returns the new Employee.
     */
    public function hire(Application $application, array $employmentData): Employee
    {
        if ($application->stage === 'hired') {
            throw new RuntimeException('Kandidat sudah diterima.');
        }

        return DB::transaction(function () use ($application, $employmentData) {
            $candidate = $application->candidate()->firstOrFail();

            $employee = Employee::create([
                'employee_number' => $employmentData['employee_number'],
                'full_name' => $candidate->full_name,
                'email' => $candidate->email,
                'phone' => $candidate->phone,
                'join_date' => $employmentData['join_date'],
                'position_id' => $employmentData['position_id'] ?? $application->vacancy?->position_id,
                'department_id' => $employmentData['department_id'] ?? null,
                'employment_status' => $employmentData['employment_status'] ?? null,
                'status' => 'active',
            ]);

            $application->update(['stage' => 'hired', 'hired_employee_id' => $employee->id]);
            $this->checklists->start($employee->id, 'onboarding');

            return $employee;
        });
    }
}
