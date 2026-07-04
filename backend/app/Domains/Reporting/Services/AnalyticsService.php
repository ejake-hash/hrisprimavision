<?php

namespace App\Domains\Reporting\Services;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\PayrollRun;
use Illuminate\Support\Carbon;

/**
 * HR analytics aggregates (FR-RPT-1 headcount, FR-RPT-6 payroll cost). Computed live over
 * the tenant-scoped tables (Layer 1 global scope + Layer 2 RLS keep these tenant-safe).
 * Heavy tenants can later be served from cached report_snapshots (§9.8) refreshed by a job.
 */
class AnalyticsService
{
    /** Headcount snapshot: total active, breakdowns, and movement within [from,to]. */
    public function headcount(?string $from = null, ?string $to = null): array
    {
        $to = $to ? Carbon::parse($to)->endOfDay() : Carbon::now()->endOfMonth();
        $from = $from ? Carbon::parse($from)->startOfDay() : $to->copy()->startOfMonth();

        $active = Employee::query()->where('status', 'active');

        $byDepartmentRaw = (clone $active)
            ->selectRaw('department_id, count(*) as c')
            ->groupBy('department_id')
            ->pluck('c', 'department_id');

        $deptNames = Department::query()
            ->whereIn('id', $byDepartmentRaw->keys()->filter())
            ->pluck('name', 'id');

        $byDepartment = $byDepartmentRaw
            ->map(fn ($count, $id) => [
                'department_id' => $id ? (int) $id : null,
                'department' => $id ? ($deptNames[$id] ?? '—') : 'Tanpa Departemen',
                'count' => (int) $count,
            ])
            ->values();

        return [
            'total_active' => (clone $active)->count(),
            'by_employment_status' => $this->groupCount((clone $active), 'employment_status'),
            'by_gender' => $this->groupCount((clone $active), 'gender'),
            'by_department' => $byDepartment,
            'new_hires' => Employee::query()->whereBetween('join_date', [$from->toDateString(), $to->toDateString()])->count(),
            'resignations' => Employee::query()->whereBetween('resign_date', [$from->toDateString(), $to->toDateString()])->count(),
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ];
    }

    /** Monthly payroll cost for a year, from finalized runs (FR-RPT-6). */
    public function payrollCost(int $year): array
    {
        $runs = PayrollRun::query()
            ->where('period_year', $year)
            ->whereIn('status', ['approved', 'paid', 'locked'])
            ->orderBy('period_month')
            ->get();

        $months = $runs->groupBy('period_month')->map(function ($group, $month) {
            return [
                'month' => (int) $month,
                'gross' => (float) $group->sum('total_gross'),
                'net' => (float) $group->sum('total_net'),
                'bpjs_company' => (float) $group->sum('total_bpjs_company'),
                'bpjs_employee' => (float) $group->sum('total_bpjs_employee'),
                'pph21' => (float) $group->sum('total_pph21'),
                'employee_count' => (int) $group->max('employee_count'),
            ];
        })->values();

        return [
            'year' => $year,
            'months' => $months,
            'total' => [
                'gross' => (float) $runs->sum('total_gross'),
                'net' => (float) $runs->sum('total_net'),
                'bpjs_company' => (float) $runs->sum('total_bpjs_company'),
                'pph21' => (float) $runs->sum('total_pph21'),
            ],
        ];
    }

    /** Turnover / attrition for a year (FR-RPT-5): monthly hires vs resignations + turnover rate. */
    public function turnover(int $year): array
    {
        $months = [];
        $totalHires = 0;
        $totalResign = 0;

        for ($m = 1; $m <= 12; $m++) {
            $start = sprintf('%04d-%02d-01', $year, $m);
            $end = Carbon::parse($start)->endOfMonth()->toDateString();

            $hires = Employee::query()->whereBetween('join_date', [$start, $end])->count();
            $resign = Employee::query()->whereBetween('resign_date', [$start, $end])->count();
            $totalHires += $hires;
            $totalResign += $resign;

            $months[] = ['month' => $m, 'hires' => $hires, 'resignations' => $resign];
        }

        $activeNow = Employee::query()->where('status', 'active')->count();
        $rate = round($totalResign / max(1, $activeNow + $totalResign) * 100, 1);

        return [
            'year' => $year,
            'months' => $months,
            'total_hires' => $totalHires,
            'total_resignations' => $totalResign,
            'active_now' => $activeNow,
            'turnover_rate' => $rate, // % of workforce that left over the year
        ];
    }

    /** Flat employee master rows for CSV/Excel export (FR-RPT-2). */
    public function employeeExportRows(): array
    {
        $departments = Department::query()->pluck('name', 'id');

        return Employee::query()
            ->orderBy('employee_number')
            ->get()
            ->map(fn (Employee $e) => [
                'employee_number' => $e->employee_number,
                'full_name' => $e->full_name,
                'department' => $e->department_id ? ($departments[$e->department_id] ?? '') : '',
                'gender' => $e->gender,
                'employment_status' => $e->employment_status,
                'join_date' => $e->join_date?->toDateString(),
                'resign_date' => $e->resign_date?->toDateString(),
                'status' => $e->status,
            ])
            ->all();
    }

    public function toCsv(array $rows): string
    {
        if ($rows === []) {
            return '';
        }

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, array_keys($rows[0]), ';');
        foreach ($rows as $row) {
            fputcsv($handle, $row, ';');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /** count(*) grouped by a column → [ ['label'=>..,'count'=>..], .. ] with nulls labeled. */
    private function groupCount($query, string $column): array
    {
        return $query
            ->selectRaw("$column as label, count(*) as c")
            ->groupBy($column)
            ->pluck('c', 'label')
            ->map(fn ($count, $label) => [
                'label' => $label === null || $label === '' ? '—' : $label,
                'count' => (int) $count,
            ])
            ->values()
            ->all();
    }
}
