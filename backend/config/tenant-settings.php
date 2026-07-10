<?php

/*
|--------------------------------------------------------------------------
| Per-tenant setting defaults
|--------------------------------------------------------------------------
|
| Central registry of configurable business-rule keys and their platform
| defaults. A tenant overrides any key by storing a row in `tenant_settings`
| (read via App\Domains\Tenancy\Support\Settings::get()). Keep every default
| here equal to the legacy hardcoded behaviour so existing tenants are
| unaffected until they opt in to a different value.
|
| Keys are flat dotted strings (NOT nested arrays) so lookups are exact.
|
*/

return [

    'defaults' => [

        // ---- Employee -------------------------------------------------------
        // Allowed employment-status values (validated on create/update). Union of
        // the internal English set and Indonesian contract types; a tenant may set
        // its own vocabulary (e.g. just ['pkwtt','pkwt']).
        'employee.employment_statuses' => [
            'probation', 'contract', 'permanent', 'resigned', 'terminated', 'pkwtt', 'pkwt',
        ],

        // ---- Payroll period -------------------------------------------------
        // Day-of-month the pay period closes. null = calendar month (day 1 .. end
        // of month). e.g. 25 = period runs the 26th of the previous month through
        // the 25th of this month.
        'payroll.cutoff_day' => null,

        // ---- Attendance -----------------------------------------------------
        // When true, lateness is judged against the employee's assigned shift for
        // the day; falls back to attendance.default_start when no shift is set.
        'attendance.shift_aware' => true,
        // Fallback expected clock-in when no shift is assigned (legacy behaviour).
        'attendance.default_start' => '08:00',
        // Minutes of tolerance before a clock-in counts as late.
        'attendance.grace_minutes' => 0,
        // Allowed values for a day's attendance status (HR corrections validate
        // against this list). Superset covers hospital codes; a tenant may trim it.
        'attendance.statuses' => [
            'present', 'late', 'absent', 'alpa', 'izin', 'sakit', 'cuti',
            'holiday', 'libur', 'off', 'dinas_luar', 'on_call', 'leave',
        ],

        // ---- Overtime -------------------------------------------------------
        // Unit time-based overtime is entered/measured in: 'hours' (legacy PP35
        // hourly) or 'minutes'.
        'overtime.unit' => 'hours',
        // Minutes shaved off each overtime entry before it is paid (e.g. a 30-min
        // "loyalty" deduction). 0 = no deduction (legacy).
        'overtime.loyalty_deduction_minutes' => 0,
        // Divisor turning monthly wage into an hourly overtime base (statutory 173).
        'overtime.hours_divisor' => 173,
        // Max overtime hours/day on a workday (PP35 cap). null = no cap.
        'overtime.max_workday_hours' => 4,
        // Per-tenant overtime categories. code => [basis, rate?, taxable, label].
        // basis: pp35 (upah/173 × PP35 units) | per_minute (net minutes × rate) |
        // per_hour (net hours × rate) | per_day (quantity × rate, or daily rate when
        // rate is null) | leave_credit (no cash, recorded only). Default = the
        // single legacy PP35 "LEMBUR" category, so existing tenants are unaffected.
        'overtime.categories' => [
            'LEMBUR' => ['basis' => 'pp35', 'taxable' => true, 'label' => 'Lembur'],
        ],

        // ---- Attendance-driven payroll deductions ---------------------------
        // Deduct pay for lateness minutes accumulated in the period.
        'payroll.deduct_late' => false,
        // Deduct pay for unexcused-absence (ALPA) days in the period.
        'payroll.deduct_alpa' => false,
        // Attendance statuses counted as an unexcused absence (ALPA) for deduction.
        'payroll.alpa_statuses' => ['absent', 'alpa'],
        // Rupiah deducted per ALPA day. null = derive (period gross ÷ working days).
        'payroll.alpa_deduction_per_day' => null,
        // Rupiah deducted per late minute. null = derive (daily rate ÷ minutes/workday).
        'payroll.late_deduction_per_minute' => null,
        // Working minutes in a standard day, used to derive the per-minute late rate.
        'payroll.minutes_per_workday' => 480,

    ],

];
