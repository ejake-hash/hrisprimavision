<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class TenantSettingsTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
    }

    private function settings(): Settings
    {
        return app(Settings::class);
    }

    public function test_get_returns_config_default_when_no_row(): void
    {
        // Legacy default from config/tenant-settings.php.
        $this->assertNull($this->settings()->get('payroll.cutoff_day'));
        $this->assertSame('08:00', $this->settings()->get('attendance.default_start'));
        $this->assertSame('hours', $this->settings()->get('overtime.unit'));
    }

    public function test_explicit_default_wins_over_config_when_no_row(): void
    {
        $this->assertSame('fallback', $this->settings()->get('unknown.key', 'fallback'));
    }

    public function test_set_persists_and_overrides_default(): void
    {
        $this->settings()->set('payroll.cutoff_day', 25);
        $this->settings()->set('overtime.unit', 'minutes');

        // Fresh service instance to prove it reads from the DB, not just memory.
        app()->forgetInstance(Settings::class);

        $this->assertSame(25, $this->settings()->get('payroll.cutoff_day'));
        $this->assertSame('minutes', $this->settings()->get('overtime.unit'));
    }

    public function test_set_invalidates_cache_within_same_instance(): void
    {
        $s = $this->settings();
        $this->assertNull($s->get('payroll.cutoff_day')); // primes the cache
        $s->set('payroll.cutoff_day', 25);
        $this->assertSame(25, $s->get('payroll.cutoff_day'));
    }

    public function test_jsonb_value_round_trips_arrays(): void
    {
        $categories = ['LEMBUR', 'GANTI_CUTI', 'TANGGAL_MERAH'];
        $this->settings()->set('overtime.categories', $categories);

        app()->forgetInstance(Settings::class);

        $this->assertSame($categories, $this->settings()->get('overtime.categories'));
    }

    public function test_settings_are_isolated_per_tenant(): void
    {
        $this->settings()->set('payroll.cutoff_day', 25);

        $other = $this->newTenant();
        $this->forTenant($other->id);
        app()->forgetInstance(Settings::class);

        // Other tenant sees the platform default, not tenant A's value.
        $this->assertNull($this->settings()->get('payroll.cutoff_day'));
    }
}
