<?php

namespace App\Domains\Core\Services;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\Position;
use App\Domains\Tenancy\Models\CompanyBranch;
use App\Domains\Tenancy\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * CSV/Excel import & export for the employee master (FR-CORE-2). A single canonical
 * column set is shared by the downloadable template, the export, and the importer so a
 * round-trip (export → edit → import) works.
 *
 * Two ergonomics for non-technical HR:
 *  - Headers are plain Indonesian labels ("Nama Lengkap", not "full_name"); the importer
 *    maps them back to internal fields and also still accepts the raw field names.
 *  - Enum values are shown/accepted in plain language ("Laki-laki", "Aktif", "Tetap"),
 *    normalized back to the stored canon (M / active / permanent) on import.
 *
 * Org relations are referenced by human label (department name, position title, branch
 * name, manager's employee number) rather than by internal id.
 */
class EmployeeImportExport
{
    /** Canonical internal column order — the contract shared by template/export/import. */
    public const COLUMNS = [
        'employee_number', 'full_name', 'email', 'phone', 'gender',
        'birth_place', 'birth_date', 'nik', 'npwp', 'ptkp_status',
        'marital_status', 'religion', 'address', 'join_date',
        'employment_status', 'status', 'department', 'position', 'branch', 'manager_number',
        'almamater', 'instagram', 'tiktok',
    ];

    /** Columns stored inside the employee `custom_fields` bag rather than as table columns. */
    private const CUSTOM_FIELD_COLUMNS = ['almamater', 'instagram', 'tiktok'];

    /** Plain-language header shown to users for each internal column. */
    public const LABELS = [
        'employee_number' => 'No. Karyawan',
        'full_name' => 'Nama Lengkap',
        'email' => 'Email',
        'phone' => 'Telepon',
        'gender' => 'Jenis Kelamin',
        'birth_place' => 'Tempat Lahir',
        'birth_date' => 'Tanggal Lahir',
        'nik' => 'NIK',
        'npwp' => 'NPWP',
        'ptkp_status' => 'Status PTKP',
        'marital_status' => 'Status Pernikahan',
        'religion' => 'Agama',
        'address' => 'Alamat',
        'join_date' => 'Tanggal Masuk',
        'employment_status' => 'Status Kepegawaian',
        'status' => 'Status Aktif',
        'department' => 'Departemen',
        'position' => 'Jabatan',
        'branch' => 'Cabang',
        'manager_number' => 'No. Karyawan Atasan',
        'almamater' => 'Almamater',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
    ];

    /** Columns holding sensitive PII — blanked in the export unless the requester may see them. */
    private const SENSITIVE = ['nik', 'npwp'];

    /** Plain-language enum values → stored canon (import). */
    private const GENDER_MAP = [
        'l' => 'M', 'laki-laki' => 'M', 'laki laki' => 'M', 'pria' => 'M', 'm' => 'M', 'male' => 'M',
        'p' => 'F', 'perempuan' => 'F', 'wanita' => 'F', 'f' => 'F', 'female' => 'F',
    ];

    private const STATUS_MAP = [
        'aktif' => 'active', 'active' => 'active',
        'nonaktif' => 'inactive', 'non aktif' => 'inactive', 'tidak aktif' => 'inactive', 'inactive' => 'inactive',
    ];

    private const EMPLOYMENT_MAP = [
        'tetap' => 'permanent', 'permanent' => 'permanent',
        'kontrak' => 'contract', 'contract' => 'contract',
        'percobaan' => 'probation', 'masa percobaan' => 'probation', 'probation' => 'probation', 'probasi' => 'probation',
        'resign' => 'resigned', 'resigned' => 'resigned', 'berhenti' => 'resigned',
        'terminated' => 'terminated', 'diberhentikan' => 'terminated',
    ];

    /** Stored canon → plain-language enum values (export/template display). */
    private const GENDER_DISPLAY = ['M' => 'Laki-laki', 'F' => 'Perempuan'];

    private const STATUS_DISPLAY = ['active' => 'Aktif', 'inactive' => 'Nonaktif'];

    private const EMPLOYMENT_DISPLAY = [
        'permanent' => 'Tetap', 'contract' => 'Kontrak', 'probation' => 'Percobaan',
        'resigned' => 'Resigned', 'terminated' => 'Terminated',
    ];

    private const DELIMITER = ';';

    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** @var array<string,string>|null cached normalized-header → internal-key lookup */
    private ?array $headerLookup = null;

    // ---- Template ----------------------------------------------------------

    public function templateCsv(): string
    {
        return $this->toCsv($this->templateRows());
    }

    public function templateXlsx(): string
    {
        return $this->toXlsx($this->templateRows());
    }

    /** One illustrative example row (plain values), to show HR the expected shape. */
    private function templateRows(): array
    {
        return [[
            'employee_number' => 'EMP-001',
            'full_name' => 'Budi Santoso',
            'email' => 'budi@contoh.id',
            'phone' => '08123456789',
            'gender' => 'Laki-laki',
            'birth_place' => 'Jakarta',
            'birth_date' => '1990-05-17',
            'nik' => '3201010101010001',
            'npwp' => '09.254.294.3-407.000',
            'ptkp_status' => 'K/1',
            'marital_status' => 'Menikah',
            'religion' => 'Islam',
            'address' => 'Jl. Merdeka No. 1',
            'join_date' => '2024-01-15',
            'employment_status' => 'Tetap',
            'status' => 'Aktif',
            'department' => 'Umum & SDM',
            'position' => 'Staf',
            'branch' => 'Kantor Pusat',
            'manager_number' => '',
            'almamater' => 'Universitas Indonesia',
            'instagram' => '@budi',
            'tiktok' => '@budi',
        ]];
    }

    // ---- Export ------------------------------------------------------------

    public function exportCsv(Collection $employees, bool $includeSensitive = false): string
    {
        return $this->toCsv($this->exportRows($employees, $includeSensitive));
    }

    public function exportXlsx(Collection $employees, bool $includeSensitive = false): string
    {
        return $this->toXlsx($this->exportRows($employees, $includeSensitive));
    }

    /** @return array<int,array<string,string>> assoc rows (plain values) keyed by internal column. */
    private function exportRows(Collection $employees, bool $includeSensitive): array
    {
        $departments = Department::query()->pluck('name', 'id');
        $positions = Position::query()->pluck('title', 'id');
        $branches = CompanyBranch::query()->pluck('name', 'id');
        $numbers = Employee::query()->pluck('employee_number', 'id');

        return $employees->map(fn (Employee $e) => [
            'employee_number' => (string) $e->employee_number,
            'full_name' => (string) $e->full_name,
            'email' => (string) $e->email,
            'phone' => (string) $e->phone,
            'gender' => self::GENDER_DISPLAY[$e->gender] ?? (string) $e->gender,
            'birth_place' => (string) $e->birth_place,
            'birth_date' => $e->birth_date?->toDateString() ?? '',
            'nik' => $includeSensitive ? (string) $e->nik : '',
            'npwp' => $includeSensitive ? (string) $e->npwp : '',
            'ptkp_status' => (string) $e->ptkp_status,
            'marital_status' => (string) $e->marital_status,
            'religion' => (string) $e->religion,
            'address' => (string) $e->address,
            'join_date' => $e->join_date?->toDateString() ?? '',
            'employment_status' => self::EMPLOYMENT_DISPLAY[$e->employment_status] ?? (string) $e->employment_status,
            'status' => self::STATUS_DISPLAY[$e->status] ?? (string) $e->status,
            'department' => $e->department_id ? (string) ($departments[$e->department_id] ?? '') : '',
            'position' => $e->position_id ? (string) ($positions[$e->position_id] ?? '') : '',
            'branch' => $e->branch_id ? (string) ($branches[$e->branch_id] ?? '') : '',
            'manager_number' => $e->manager_id ? (string) ($numbers[$e->manager_id] ?? '') : '',
            'almamater' => (string) ($e->custom_fields['almamater'] ?? ''),
            'instagram' => (string) ($e->custom_fields['instagram'] ?? ''),
            'tiktok' => (string) ($e->custom_fields['tiktok'] ?? ''),
        ])->all();
    }

    // ---- Import ------------------------------------------------------------

    /**
     * Parse an uploaded CSV/XLSX and create employees. Rows validate individually so a bad
     * row never blocks the good ones. Returns ['created', 'failed', 'errors' => [{row, messages}]].
     */
    public function import(UploadedFile $file): array
    {
        $matrix = $this->isSpreadsheet($file) ? $this->readSpreadsheet($file) : $this->readCsv($file);
        $rows = $this->mapRows($matrix);

        if ($rows === []) {
            return ['created' => 0, 'failed' => 0, 'errors' => [
                ['row' => 0, 'messages' => ['File kosong atau judul kolom tidak dikenali. Gunakan template yang disediakan.']],
            ]];
        }

        // Resolve label → id maps once (case-insensitive), tenant-scoped by the global scope.
        $departments = $this->lookupMap(Department::query()->pluck('id', 'name'));
        $positions = $this->lookupMap(Position::query()->pluck('id', 'title'));
        $branches = $this->lookupMap(CompanyBranch::query()->pluck('id', 'name'));
        $managers = $this->lookupMap(Employee::query()->pluck('id', 'employee_number'));

        $statuses = (array) app(Settings::class)->get('employee.employment_statuses');

        $created = 0;
        $errors = [];
        $seen = [];

        foreach ($rows as $i => $r) {
            $line = $i + 2; // account for the header line
            $rowErrors = [];

            $deptId = $this->resolve($r['department'], $departments, 'Departemen', $rowErrors);
            $posId = $this->resolve($r['position'], $positions, 'Jabatan', $rowErrors);
            $branchId = $this->resolve($r['branch'], $branches, 'Cabang', $rowErrors);
            $managerId = $this->resolve($r['manager_number'], $managers, 'No. Karyawan atasan', $rowErrors);

            $numberKey = mb_strtolower($r['employee_number']);
            if ($numberKey !== '' && isset($seen[$numberKey])) {
                $rowErrors[] = "No. Karyawan '{$r['employee_number']}' duplikat di dalam file.";
            }

            $payload = array_filter([
                'employee_number' => $r['employee_number'],
                'full_name' => $r['full_name'],
                'email' => $r['email'],
                'phone' => $r['phone'],
                'gender' => $this->normalizeValue('gender', $r['gender']),
                'birth_place' => $r['birth_place'],
                'birth_date' => $r['birth_date'],
                'nik' => $r['nik'],
                'npwp' => $r['npwp'],
                'ptkp_status' => strtoupper($r['ptkp_status']),
                'marital_status' => $r['marital_status'],
                'religion' => $r['religion'],
                'address' => $r['address'],
                'join_date' => $r['join_date'],
                'employment_status' => $this->normalizeValue('employment_status', $r['employment_status']),
                'status' => $this->normalizeValue('status', $r['status']),
                'branch_id' => $branchId,
                'department_id' => $deptId,
                'position_id' => $posId,
                'manager_id' => $managerId,
            ], fn ($v) => $v !== '' && $v !== null);

            // Alma mater + socials live in the custom_fields bag, keyed by column name.
            $custom = array_filter(
                array_intersect_key($r, array_flip(self::CUSTOM_FIELD_COLUMNS)),
                fn ($v) => $v !== '' && $v !== null,
            );
            if ($custom !== []) {
                $payload['custom_fields'] = $custom;
            }

            $validator = Validator::make($payload, $this->rules($statuses), [], self::LABELS);
            if ($validator->fails()) {
                $rowErrors = array_merge($rowErrors, $validator->errors()->all());
            }

            if ($rowErrors !== []) {
                $errors[] = ['row' => $line, 'messages' => array_values($rowErrors)];

                continue;
            }

            try {
                Employee::create($payload);
                $created++;
                $seen[$numberKey] = true;
            } catch (\Throwable $e) {
                $errors[] = ['row' => $line, 'messages' => ['Gagal menyimpan baris ini.']];
            }
        }

        return ['created' => $created, 'failed' => count($errors), 'errors' => $errors];
    }

    /** Per-row validation — mirrors StoreEmployeeRequest against the already-resolved payload. */
    private function rules(array $statuses): array
    {
        return [
            'employee_number' => ['required', 'string', 'max:50', Rule::unique('employees', 'employee_number')],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', Rule::in(['M', 'F'])],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'nik' => ['nullable', 'string', 'size:16'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'ptkp_status' => ['nullable', Rule::in(['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'])],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'religion' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'position_id' => ['nullable', 'integer'],
            'manager_id' => ['nullable', 'integer'],
            'join_date' => ['required', 'date'],
            'employment_status' => ['nullable', Rule::in($statuses)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'custom_fields' => ['nullable', 'array'],
        ];
    }

    // ---- Value helpers -----------------------------------------------------

    /** Normalize a plain-language enum value to the stored canon; passes others through. */
    private function normalizeValue(string $key, string $value): string
    {
        if ($value === '') {
            return '';
        }

        $k = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));

        return match ($key) {
            'gender' => self::GENDER_MAP[$k] ?? strtoupper($value),
            'status' => self::STATUS_MAP[$k] ?? strtolower($value),
            'employment_status' => self::EMPLOYMENT_MAP[$k] ?? strtolower($value),
            default => $value,
        };
    }

    /** A label → id lookup keyed by normalized label (drops blank keys). */
    private function lookupMap(Collection $idByLabel): array
    {
        $map = [];
        foreach ($idByLabel as $label => $id) {
            $key = mb_strtolower(trim((string) $label));
            if ($key !== '') {
                $map[$key] = $id;
            }
        }

        return $map;
    }

    /** Resolve a human label to its id; records an error (and returns '') when unknown. */
    private function resolve(string $label, array $map, string $what, array &$errors): int|string|null
    {
        if ($label === '') {
            return null;
        }

        $id = $map[mb_strtolower($label)] ?? null;
        if ($id === null) {
            $errors[] = "$what '$label' tidak ditemukan.";

            return '';
        }

        return (int) $id;
    }

    // ---- Row / header mapping ---------------------------------------------

    /**
     * Turn a raw cell matrix (first row = header) into assoc rows keyed by internal column.
     * Header cells are matched against both the plain labels and the raw field names.
     *
     * @param  array<int,array<int,string>>  $matrix
     * @return array<int,array<string,string>>
     */
    private function mapRows(array $matrix): array
    {
        if ($matrix === []) {
            return [];
        }

        $header = array_shift($matrix);
        $keyByIndex = [];
        foreach ($header as $i => $cell) {
            $key = $this->headerKey((string) $cell);
            if ($key !== null) {
                $keyByIndex[$i] = $key;
            }
        }

        if ($keyByIndex === []) {
            return [];
        }

        $rows = [];
        foreach ($matrix as $cells) {
            if (! array_filter($cells, fn ($c) => trim((string) $c) !== '')) {
                continue; // skip fully blank rows
            }
            $row = array_fill_keys(self::COLUMNS, '');
            foreach ($keyByIndex as $i => $key) {
                $row[$key] = isset($cells[$i]) ? trim((string) $cells[$i]) : '';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /** Match one header cell to an internal column key (plain label OR raw field name). */
    private function headerKey(string $header): ?string
    {
        if ($this->headerLookup === null) {
            $map = [];
            foreach (self::COLUMNS as $key) {
                $map[$this->normalizeHeader($key)] = $key;
                $map[$this->normalizeHeader(self::LABELS[$key])] = $key;
            }
            $this->headerLookup = $map;
        }

        return $this->headerLookup[$this->normalizeHeader($header)] ?? null;
    }

    /** Lowercase, strip dots/underscores, collapse spaces — so "No. Karyawan" == "no karyawan". */
    private function normalizeHeader(string $s): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', str_replace(['.', '_'], ' ', $s))));
    }

    // ---- Writers -----------------------------------------------------------

    /** Write assoc rows to a `;`-delimited CSV string with the plain-language header. */
    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, array_values(self::LABELS), self::DELIMITER);
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($c) => $row[$c] ?? '', self::COLUMNS), self::DELIMITER);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".($csv ?: ''); // BOM so Excel reads UTF-8 correctly
    }

    /** Write assoc rows to an .xlsx binary string; all cells forced to text (NIK etc. stay intact). */
    private function toXlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Karyawan');

        $col = 1;
        foreach (self::COLUMNS as $key) {
            $sheet->setCellValueExplicit([$col++, 1], self::LABELS[$key], DataType::TYPE_STRING);
        }

        $rowNum = 2;
        foreach ($rows as $row) {
            $col = 1;
            foreach (self::COLUMNS as $key) {
                $sheet->setCellValueExplicit([$col++, $rowNum], (string) ($row[$key] ?? ''), DataType::TYPE_STRING);
            }
            $rowNum++;
        }

        $lastCol = Coordinate::stringFromColumnIndex(count(self::COLUMNS));
        $sheet->getStyle('A1:'.$lastCol.'1')->getFont()->setBold(true);
        $sheet->setAutoFilter('A1:'.$lastCol.'1');
        for ($c = 1; $c <= count(self::COLUMNS); $c++) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }

        ob_start();
        (new XlsxWriter($spreadsheet))->save('php://output');
        $content = (string) ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return $content;
    }

    // ---- Readers -----------------------------------------------------------

    private function isSpreadsheet(UploadedFile $file): bool
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: (string) $file->guessExtension());

        return in_array($ext, ['xlsx', 'xls'], true) || $file->getMimeType() === self::XLSX_MIME;
    }

    /** Read an .xlsx/.xls upload into a raw cell matrix; date cells become Y-m-d strings. */
    private function readSpreadsheet(UploadedFile $file): array
    {
        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        $lastRow = $sheet->getHighestDataRow();
        $lastCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $matrix = [];
        for ($r = 1; $r <= $lastRow; $r++) {
            $cells = [];
            for ($c = 1; $c <= $lastCol; $c++) {
                $cell = $sheet->getCell([$c, $r]);
                $value = $cell->getValue();
                if ($value !== null && $value !== '' && ExcelDate::isDateTime($cell)) {
                    $value = ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
                }
                $cells[] = $value === null ? '' : trim((string) $value);
            }
            $matrix[] = $cells;
        }

        return $matrix;
    }

    /** Read a CSV upload into a raw cell matrix; auto-detects `;`/`,` and strips the UTF-8 BOM. */
    private function readCsv(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());
        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (trim($content) === '') {
            return [];
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $matrix = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $matrix[] = array_map(fn ($c) => trim((string) $c), $data);
        }
        fclose($handle);

        return $matrix;
    }
}
