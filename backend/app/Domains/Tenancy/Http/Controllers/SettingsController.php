<?php

namespace App\Domains\Tenancy\Http\Controllers;

use App\Domains\Tenancy\Support\Settings;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Per-tenant configuration surface (the tenant_settings backbone). Exposes the
 * configurable business-rule knobs (payroll cutoff, overtime model, attendance
 * grace/statuses, deduction toggles, employment-status vocabulary) so an admin
 * can tune them from the app. Gated by company.configure (Direktur/Owner).
 */
class SettingsController extends Controller
{
    /** Editable keys with their coercion type. Mirrors config/tenant-settings.php. */
    private const TYPES = [
        'employee.employment_statuses' => 'string_list',
        'payroll.cutoff_day' => 'nullable_int',
        'attendance.shift_aware' => 'bool',
        'attendance.default_start' => 'string',
        'attendance.grace_minutes' => 'int',
        'attendance.statuses' => 'string_list',
        'overtime.unit' => 'unit',
        'overtime.loyalty_deduction_minutes' => 'int',
        'overtime.hours_divisor' => 'int',
        'overtime.max_workday_hours' => 'nullable_int',
        'overtime.categories' => 'categories',
        'payroll.deduct_late' => 'bool',
        'payroll.deduct_alpa' => 'bool',
        'payroll.alpa_statuses' => 'string_list',
        'payroll.alpa_deduction_per_day' => 'nullable_float',
        'payroll.late_deduction_per_minute' => 'nullable_float',
        'payroll.minutes_per_workday' => 'int',
    ];

    public function __construct(private readonly Settings $settings) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('company.configure'), 403);

        return response()->json(['data' => $this->snapshot()]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('company.configure'), 403);

        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            if (! array_key_exists($key, self::TYPES)) {
                abort(422, "Setting tidak dikenal: {$key}");
            }
            $this->settings->set($key, $this->coerce($key, $value));
        }

        return response()->json(['data' => $this->snapshot()]);
    }

    /** Current effective values (defaults + overrides) plus the platform defaults. */
    private function snapshot(): array
    {
        $defaults = config('tenant-settings.defaults', []);
        $values = [];
        foreach (array_keys(self::TYPES) as $key) {
            $values[$key] = $this->settings->get($key);
        }

        return ['values' => $values, 'defaults' => $defaults];
    }

    private function coerce(string $key, mixed $value): mixed
    {
        return match (self::TYPES[$key]) {
            'bool' => (bool) $value,
            'int' => (int) $value,
            'nullable_int' => ($value === null || $value === '') ? null : (int) $value,
            'nullable_float' => ($value === null || $value === '') ? null : (float) $value,
            'string' => (string) $value,
            'string_list' => array_values(array_filter(array_map('strval', (array) $value), fn ($v) => $v !== '')),
            'unit' => in_array($value, ['hours', 'minutes'], true) ? $value : abort(422, 'overtime.unit harus hours atau minutes.'),
            'categories' => $this->coerceCategories($value),
            default => $value,
        };
    }

    /** Normalise the overtime category map: code => [basis, rate?, taxable, label]. */
    private function coerceCategories(mixed $value): array
    {
        $bases = ['pp35', 'per_minute', 'per_hour', 'per_day', 'leave_credit'];
        $out = [];

        foreach ((array) $value as $code => $cat) {
            $cat = (array) $cat;
            $basis = $cat['basis'] ?? 'pp35';
            if (! in_array($basis, $bases, true)) {
                abort(422, "Basis kategori lembur tidak dikenal: {$basis}");
            }
            $out[(string) $code] = array_filter([
                'basis' => $basis,
                'rate' => isset($cat['rate']) && $cat['rate'] !== '' && $cat['rate'] !== null ? (float) $cat['rate'] : null,
                'taxable' => (bool) ($cat['taxable'] ?? true),
                'label' => (string) ($cat['label'] ?? $code),
            ], fn ($v) => $v !== null);
        }

        return $out;
    }
}
