<?php

namespace Tests\Feature\Employee;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\Position;
use App\Domains\Core\Services\EmployeeImportExport;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class EmployeeImportExportTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
    }

    public function test_search_and_column_filters_narrow_the_list(): void
    {
        $this->forTenant($this->tenant->id);
        $dept = Department::factory()->create(['name' => 'Keuangan']);
        Employee::factory()->create(['full_name' => 'Siti Aminah', 'department_id' => $dept->id, 'status' => 'active']);
        Employee::factory()->create(['full_name' => 'Budi Santoso', 'status' => 'inactive']);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        // Free-text search (case-insensitive) on the name.
        $this->getJson('/api/v1/employees?search=siti')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.full_name', 'Siti Aminah');

        // Department filter.
        $this->getJson('/api/v1/employees?department_id='.$dept->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.full_name', 'Siti Aminah');

        // Status filter.
        $this->getJson('/api/v1/employees?status=inactive')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.full_name', 'Budi Santoso');
    }

    public function test_admin_can_export_filtered_employees_as_csv(): void
    {
        $this->forTenant($this->tenant->id);
        Employee::factory()->create(['employee_number' => 'EMP-777', 'full_name' => 'Export Me']);
        Employee::factory()->create(['employee_number' => 'EMP-888', 'full_name' => 'Skip Me']);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $res = $this->get('/api/v1/employees/export?format=csv&search=Export');
        $res->assertOk();
        $res->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $body = $res->getContent();
        $this->assertStringContainsString('No. Karyawan', $body);   // plain-language header
        $this->assertStringContainsString('Nama Lengkap', $body);
        $this->assertStringContainsString('EMP-777', $body);
        $this->assertStringNotContainsString('EMP-888', $body);
    }

    public function test_admin_can_export_as_xlsx(): void
    {
        $this->forTenant($this->tenant->id);
        Employee::factory()->create(['employee_number' => 'EMP-XLS', 'full_name' => 'Excel Row']);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $res = $this->get('/api/v1/employees/export?format=xlsx');
        $res->assertOk();
        $res->assertHeader('Content-Type', self::XLSX_MIME);
        // .xlsx is a ZIP container — starts with the PK signature.
        $this->assertStringStartsWith('PK', $res->getContent());
    }

    public function test_csv_template_carries_plain_language_header(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $res = $this->get('/api/v1/employees/import/template?format=csv');
        $res->assertOk();
        // Multi-word headers are CSV-quoted; assert each label independently.
        $this->assertStringContainsString('No. Karyawan', $res->getContent());
        $this->assertStringContainsString('Nama Lengkap', $res->getContent());
    }

    public function test_xlsx_template_is_the_default(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $res = $this->get('/api/v1/employees/import/template');
        $res->assertOk();
        $res->assertHeader('Content-Type', self::XLSX_MIME);
    }

    public function test_import_creates_valid_rows_and_reports_bad_ones(): void
    {
        $this->forTenant($this->tenant->id);
        Department::factory()->create(['name' => 'Keuangan']);
        Position::factory()->create(['title' => 'Staf']);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        // Header uses the raw field names — still accepted for backwards compatibility.
        $csv = $this->rawCsv([
            ['employee_number' => 'EMP-IMP-1', 'full_name' => 'Import Satu', 'join_date' => '2024-02-01',
                'employment_status' => 'permanent', 'status' => 'active', 'department' => 'Keuangan', 'position' => 'Staf'],
            ['employee_number' => 'EMP-IMP-2', 'status' => 'active'], // missing full_name + join_date
            ['employee_number' => 'EMP-IMP-3', 'full_name' => 'Import Tiga', 'join_date' => '2024-03-01', 'department' => 'TidakAda'],
        ]);

        $this->post('/api/v1/employees/import', [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
        ])
            ->assertOk()
            ->assertJsonPath('created', 1)
            ->assertJsonPath('failed', 2);

        // The request cleared the RLS session var — re-establish tenant context to read back.
        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('employees', [
            'employee_number' => 'EMP-IMP-1',
            'full_name' => 'Import Satu',
            'tenant_id' => $this->tenant->id,
        ]);
        $this->assertDatabaseMissing('employees', ['employee_number' => 'EMP-IMP-2']);
    }

    public function test_import_csv_with_plain_headers_and_values(): void
    {
        $this->forTenant($this->tenant->id);
        Department::factory()->create(['name' => 'Keuangan']);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $csv = "No. Karyawan;Nama Lengkap;Jenis Kelamin;Tanggal Masuk;Status Kepegawaian;Status Aktif;Departemen\n"
            ."EMP-CSV-1;CSV Satu;Perempuan;2024-05-01;Kontrak;Aktif;Keuangan\n";

        $this->post('/api/v1/employees/import', [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
        ])
            ->assertOk()
            ->assertJsonPath('created', 1)
            ->assertJsonPath('failed', 0);

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('employees', [
            'employee_number' => 'EMP-CSV-1',
            'gender' => 'F',                 // "Perempuan" → F
            'employment_status' => 'contract', // "Kontrak" → contract
            'status' => 'active',            // "Aktif" → active
        ]);
    }

    public function test_import_reads_xlsx_with_plain_headers_and_values(): void
    {
        $this->forTenant($this->tenant->id);
        Department::factory()->create(['name' => 'Keuangan']);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $file = $this->xlsxUpload([
            ['No. Karyawan', 'Nama Lengkap', 'Jenis Kelamin', 'Tanggal Masuk', 'Status Kepegawaian', 'Status Aktif', 'Departemen'],
            ['EMP-XL-1', 'Excel Satu', 'Laki-laki', '2024-04-01', 'Tetap', 'Aktif', 'Keuangan'],
        ]);

        $this->post('/api/v1/employees/import', ['file' => $file])
            ->assertOk()
            ->assertJsonPath('created', 1)
            ->assertJsonPath('failed', 0);

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('employees', [
            'employee_number' => 'EMP-XL-1',
            'gender' => 'M',                   // "Laki-laki" → M
            'employment_status' => 'permanent', // "Tetap" → permanent
            'status' => 'active',
        ]);
    }

    public function test_import_routes_almamater_and_socials_into_custom_fields(): void
    {
        $this->forTenant($this->tenant->id);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $csv = "No. Karyawan;Nama Lengkap;Tanggal Masuk;Almamater;Instagram;TikTok\n"
            ."EMP-CF-1;Custom Satu;2024-06-01;Universitas Indonesia;@budi;@buditiktok\n";

        $this->post('/api/v1/employees/import', [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
        ])
            ->assertOk()
            ->assertJsonPath('created', 1)
            ->assertJsonPath('failed', 0);

        $this->forTenant($this->tenant->id);
        $employee = Employee::where('employee_number', 'EMP-CF-1')->firstOrFail();
        // jsonb does not preserve key order — compare canonically.
        $this->assertEqualsCanonicalizing([
            'almamater' => 'Universitas Indonesia',
            'instagram' => '@budi',
            'tiktok' => '@buditiktok',
        ], $employee->custom_fields);
    }

    public function test_export_includes_almamater_and_socials(): void
    {
        $this->forTenant($this->tenant->id);
        Employee::factory()->create([
            'employee_number' => 'EMP-EXP-CF',
            'custom_fields' => ['almamater' => 'ITB', 'instagram' => '@eka'],
        ]);

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $body = $this->get('/api/v1/employees/export?format=csv')->assertOk()->getContent();
        $this->assertStringContainsString('Almamater', $body); // header
        $this->assertStringContainsString('ITB', $body);
        $this->assertStringContainsString('@eka', $body);
    }

    public function test_import_is_forbidden_without_create_permission(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));

        $this->post('/api/v1/employees/import', [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $this->rawCsv([])),
        ])->assertStatus(403);
    }

    /** Build a `;`-delimited CSV with the raw internal field names as the header. */
    private function rawCsv(array $rows): string
    {
        $cols = EmployeeImportExport::COLUMNS;
        $lines = [implode(';', $cols)];
        foreach ($rows as $vals) {
            $lines[] = implode(';', array_map(fn ($c) => $vals[$c] ?? '', $cols));
        }

        return implode("\n", $lines)."\n";
    }

    /** Write a 2D array to a real .xlsx and wrap it as a test upload. */
    private function xlsxUpload(array $matrix): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($matrix, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'emp').'.xlsx';
        (new XlsxWriter($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile($path, 'karyawan.xlsx', self::XLSX_MIME, null, true);
    }
}
