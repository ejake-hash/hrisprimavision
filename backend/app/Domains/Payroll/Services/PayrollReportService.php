<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Payroll\Models\PayrollRun;

/**
 * Builds statutory report recaps from a run's payslips (FR-RPT-3 SIPP, report.pph21).
 * Source of truth is the stored payslip snapshot (incl. breakdown), so a report always matches
 * exactly what was calculated. Official file formats (SIPP upload, Coretax XML) are a later layer.
 */
class PayrollReportService
{
    /** BPJS contribution recap per employee (JHT/JP/JKK/JKM/Kesehatan, employer + employee). */
    public function sipp(PayrollRun $run): array
    {
        $rows = [];
        foreach ($run->payslips()->with('employee:id,employee_number,full_name')->orderBy('id')->get() as $slip) {
            $er = $slip->breakdown['bpjs']['employer'] ?? [];
            $ee = $slip->breakdown['bpjs']['employee'] ?? [];

            $rows[] = [
                'employee_number' => $slip->employee?->employee_number,
                'full_name' => $slip->employee?->full_name,
                'upah' => (float) $slip->bpjs_base,
                'jht_employer' => (float) ($er['JHT'] ?? 0),
                'jht_employee' => (float) ($ee['JHT'] ?? 0),
                'jp_employer' => (float) ($er['JP'] ?? 0),
                'jp_employee' => (float) ($ee['JP'] ?? 0),
                'jkk' => (float) ($er['JKK'] ?? 0),
                'jkm' => (float) ($er['JKM'] ?? 0),
                'kesehatan_employer' => (float) ($er['KESEHATAN'] ?? 0),
                'kesehatan_employee' => (float) ($ee['KESEHATAN'] ?? 0),
                'total_employee' => (float) $slip->bpjs_employee,
                'total_employer' => (float) $slip->bpjs_company,
            ];
        }

        return $rows;
    }

    /** PPh 21 recap per employee for the run (bruto, PTKP, category, tax). */
    public function pph21(PayrollRun $run): array
    {
        $rows = [];
        foreach ($run->payslips()->with('employee:id,employee_number,full_name,npwp')->orderBy('id')->get() as $slip) {
            $rows[] = [
                'employee_number' => $slip->employee?->employee_number,
                'full_name' => $slip->employee?->full_name,
                'npwp' => $slip->employee?->npwp,
                'ptkp_status' => $slip->ptkp_status,
                'ter_category' => $slip->ter_category,
                'bruto' => (float) $slip->taxable_gross,
                'pph21' => (float) $slip->pph21,
            ];
        }

        return $rows;
    }

    /** Bank disbursement file rows (FR-PAY-10): one credit per employee for their net pay. */
    public function disbursement(PayrollRun $run): array
    {
        $rows = [];
        foreach ($run->payslips()->with(['employee.bankAccounts'])->orderBy('id')->get() as $slip) {
            $bank = $slip->employee?->bankAccounts->firstWhere('is_primary', true)
                ?? $slip->employee?->bankAccounts->first();

            $rows[] = [
                'employee_number' => $slip->employee?->employee_number,
                'full_name' => $slip->employee?->full_name,
                'bank_code' => $bank?->bank_code,
                'bank_name' => $bank?->bank_name,
                'account_number' => $bank?->account_number,
                'account_holder' => $bank?->account_holder ?? $slip->employee?->full_name,
                'amount' => (float) $slip->net,
            ];
        }

        return $rows;
    }

    /**
     * Annual bukti potong 1721-A1 (FR-PAY-14): aggregate an employee's regular runs for a year into
     * the yearly bruto / biaya jabatan / net-tax figures. Coretax XML export is a later layer.
     */
    public function buktiPotongA1(int $employeeId, int $year): array
    {
        $slips = \App\Domains\Payroll\Models\Payslip::query()
            ->where('employee_id', $employeeId)
            ->whereHas('run', fn ($q) => $q->where('period_year', $year)->where('type', 'regular')
                ->whereIn('status', ['approved', 'paid', 'locked']))
            ->with('employee:id,employee_number,full_name,npwp,ptkp_status')
            ->get();

        $employee = $slips->first()?->employee;

        return [
            'employee' => [
                'employee_number' => $employee?->employee_number,
                'full_name' => $employee?->full_name,
                'npwp' => $employee?->npwp,
                'ptkp_status' => $employee?->ptkp_status,
            ],
            'year' => $year,
            'months_included' => $slips->count(),
            'bruto' => round((float) $slips->sum('taxable_gross'), 2),
            'biaya_jabatan' => round((float) $slips->sum('biaya_jabatan'), 2),
            'bpjs_employee' => round((float) $slips->sum('bpjs_employee'), 2),
            'pph21' => round((float) $slips->sum('pph21'), 2),
            'net' => round((float) $slips->sum('net'), 2),
        ];
    }

    /** Render report rows to a CSV string (semicolon-delimited, Excel-friendly for id-ID). */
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
}
