<?php

namespace App\Domains\Payroll\Services;

use Illuminate\Support\Facades\DB;

/**
 * Resolves versioned regulatory parameters (TER, progressive Pasal 17, PTKP, BPJS, JKK) as of a
 * given date. Every lookup selects the row with the latest effective_date <= $date, so historical
 * runs stay accurate when rules change. Rows are cached in-memory per resolver instance.
 *
 * These tables are platform-global (no tenant_id / no RLS), so they are queried directly.
 */
class PayrollParameterResolver
{
    private array $cache = [];

    /** Effective monthly TER rate (fraction) for a category and monthly bruto. */
    public function terRate(string $category, float $monthlyBruto, string $date): float
    {
        $rows = $this->cache["ter:$category:$date"] ??= DB::table('tax_ter_brackets')
            ->where('category', $category)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->get(['income_from', 'income_to', 'rate', 'effective_date']);

        // Keep only the newest effective_date generation, then match the bracket.
        $latest = $rows->max('effective_date');
        $bruto = (int) floor($monthlyBruto);

        foreach ($rows->where('effective_date', $latest) as $r) {
            if ($bruto >= $r->income_from && ($r->income_to === null || $bruto <= $r->income_to)) {
                return (float) $r->rate;
            }
        }

        return 0.0;
    }

    /** Total annual PPh 21 under the progressive Pasal 17 schedule for a given PKP. */
    public function progressiveTax(float $annualPkp, string $date): float
    {
        $rows = $this->cache["prog:$date"] ??= DB::table('tax_progressive_brackets')
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->get(['income_from', 'income_to', 'rate', 'effective_date']);

        $latest = $rows->max('effective_date');
        $pkp = max(0.0, $annualPkp);
        $tax = 0.0;

        foreach ($rows->where('effective_date', $latest)->sortBy('income_from') as $r) {
            if ($pkp <= $r->income_from) {
                break;
            }
            $upper = $r->income_to === null ? $pkp : min($pkp, (float) $r->income_to);
            $tax += ($upper - $r->income_from) * (float) $r->rate;
        }

        // PPh is always expressed in whole rupiah.
        return round($tax, 0);
    }

    /** Annual PTKP amount for a marital/dependant status. */
    public function ptkp(string $status, string $date): float
    {
        $row = $this->cache["ptkp:$status:$date"] ??= DB::table('ptkp_amounts')
            ->where('status', $status)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->first(['annual_amount']);

        return (float) ($row->annual_amount ?? 0);
    }

    /** BPJS parameter row for a program (employer_rate, employee_rate, wage_cap, wage_floor_type). */
    public function bpjs(string $program, string $date): ?object
    {
        return $this->cache["bpjs:$program:$date"] ??= DB::table('bpjs_parameters')
            ->where('program', $program)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->first(['employer_rate', 'employee_rate', 'wage_cap', 'wage_floor_type']);
    }

    /** UMP/UMK amount for a region (BPS code) and year; null if unknown. Used as BPJS Kesehatan floor. */
    public function minimumWage(?string $regionCode, int $year): ?float
    {
        if ($regionCode === null || $regionCode === '') {
            return null;
        }

        $row = $this->cache["umw:$regionCode:$year"] ??= DB::table('minimum_wages')
            ->where('region_code', $regionCode)
            ->where('effective_year', '<=', $year)
            ->orderByDesc('effective_year')
            ->first(['amount']);

        return $row ? (float) $row->amount : null;
    }

    /** JKK premium rate (fraction) for a risk class code (I–V). */
    public function jkkRate(string $classCode, string $date): float
    {
        $row = $this->cache["jkk:$classCode:$date"] ??= DB::table('jkk_risk_classes')
            ->where('class_code', $classCode)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->first(['rate']);

        return (float) ($row->rate ?? 0);
    }
}
