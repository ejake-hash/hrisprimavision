<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class SettingsApiTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
    }

    public function test_index_returns_effective_values_and_defaults(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        // Keys contain dots, so read the payload and index directly (assertJsonPath
        // would treat the dot as nesting).
        $data = $this->getJson('/api/v1/settings')->assertOk()->json('data');

        $this->assertNull($data['values']['payroll.cutoff_day']);
        $this->assertSame('hours', $data['values']['overtime.unit']);
        $this->assertSame('hours', $data['defaults']['overtime.unit']);
    }

    public function test_update_persists_and_coerces_types(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $data = $this->putJson('/api/v1/settings', [
            'settings' => [
                'payroll.cutoff_day' => '25',        // string → int
                'overtime.unit' => 'minutes',
                'overtime.loyalty_deduction_minutes' => '30',
                'attendance.shift_aware' => false,
                'payroll.deduct_alpa' => true,
            ],
        ])->assertOk()->json('data');

        $this->assertSame(25, $data['values']['payroll.cutoff_day']);
        $this->assertSame('minutes', $data['values']['overtime.unit']);

        // Effective through the service too.
        $this->forTenant($this->tenant->id);
        app()->forgetInstance(Settings::class);
        $this->assertSame(25, app(Settings::class)->get('payroll.cutoff_day'));
        $this->assertSame(30, app(Settings::class)->get('overtime.loyalty_deduction_minutes'));
        $this->assertFalse(app(Settings::class)->get('attendance.shift_aware'));
    }

    public function test_update_normalises_overtime_categories(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->putJson('/api/v1/settings', [
            'settings' => [
                'overtime.categories' => [
                    'LEMBUR' => ['basis' => 'per_minute', 'rate' => '1000', 'taxable' => true, 'label' => 'Lembur'],
                    'GANTI_CUTI' => ['basis' => 'leave_credit', 'taxable' => false, 'label' => 'Ganti Cuti'],
                ],
            ],
        ])->assertOk();

        $this->forTenant($this->tenant->id);
        app()->forgetInstance(Settings::class);
        $cats = app(Settings::class)->get('overtime.categories');
        $this->assertSame('per_minute', $cats['LEMBUR']['basis']);
        $this->assertEquals(1000, $cats['LEMBUR']['rate']);
        $this->assertArrayNotHasKey('rate', $cats['GANTI_CUTI']); // null rate stripped
    }

    public function test_unknown_key_is_rejected(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->putJson('/api/v1/settings', ['settings' => ['bogus.key' => 1]])
            ->assertStatus(422);
    }

    public function test_non_admin_cannot_read_or_write_settings(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->getJson('/api/v1/settings')->assertForbidden();
        $this->putJson('/api/v1/settings', ['settings' => ['payroll.cutoff_day' => 25]])->assertForbidden();
    }

    public function test_invalid_overtime_unit_rejected(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));
        $this->putJson('/api/v1/settings', ['settings' => ['overtime.unit' => 'weeks']])
            ->assertStatus(422);
    }
}
