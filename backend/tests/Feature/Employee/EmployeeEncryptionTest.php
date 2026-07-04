<?php

namespace Tests\Feature\Employee;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class EmployeeEncryptionTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
    }

    public function test_nik_is_encrypted_at_rest_and_decrypts(): void
    {
        $employee = Employee::factory()->create(['nik' => '1234567890123456']);

        // Round-trips through the model.
        $this->assertSame('1234567890123456', $employee->fresh()->nik);

        // Ciphertext (not plaintext) is what actually lives in the column.
        $raw = DB::table('employees')->where('id', $employee->id)->value('nik');
        $this->assertNotSame('1234567890123456', $raw);

        // Blind index enables equality lookup without decrypting.
        $this->assertSame(Employee::blindIndex('1234567890123456'), $employee->nik_hash);
        $found = Employee::where('nik_hash', Employee::blindIndex('1234567890123456'))->first();
        $this->assertTrue($found->is($employee));
    }

    public function test_duplicate_nik_rejected_within_tenant(): void
    {
        Employee::factory()->create(['nik' => '1111222233334444']);

        $this->expectException(QueryException::class);
        Employee::factory()->create(['nik' => '1111222233334444']);
    }
}
