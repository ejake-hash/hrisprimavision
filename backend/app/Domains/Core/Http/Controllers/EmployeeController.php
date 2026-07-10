<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Http\Requests\StoreEmployeeRequest;
use App\Domains\Core\Http\Requests\UpdateEmployeeRequest;
use App\Domains\Core\Http\Resources\EmployeeResource;
use App\Domains\Core\Models\Employee;
use App\Domains\Core\Services\EmployeeImportExport;
use App\Domains\Core\Services\EmployeePhotoService;
use App\Domains\Core\Services\OrgTreeResolver;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EmployeeController extends Controller
{
    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function index(Request $request, OrgTreeResolver $orgTree): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Employee::class);

        $query = $this->scopedQuery($request, $orgTree)->with(['department:id,name', 'position:id,title']);
        $this->applyFilters($query, $request);

        // Unpaginated lightweight list for pickers (e.g. the account-creation
        // combobox), still respecting the scope applied above.
        if ($request->boolean('all')) {
            return EmployeeResource::collection($query->orderBy('full_name')->get());
        }

        return EmployeeResource::collection(
            $query->orderByDesc('id')->cursorPaginate(20)->withQueryString(),
        );
    }

    /** Export the (filtered) employee master — round-trips with the import template. `?format=xlsx|csv`. */
    public function export(Request $request, OrgTreeResolver $orgTree, EmployeeImportExport $io): Response
    {
        abort_unless($request->user()->can('employee.export'), 403);

        $query = $this->scopedQuery($request, $orgTree);
        $this->applyFilters($query, $request);
        $employees = $query->orderBy('employee_number')->get();

        // NIK/NPWP are sensitive PII — only included for users who may see them.
        $sensitive = (bool) $request->user()->can('employee.view_salary');
        $xlsx = $request->query('format') === 'xlsx';

        [$body, $mime] = $xlsx
            ? [$io->exportXlsx($employees, $sensitive), self::XLSX_MIME]
            : [$io->exportCsv($employees, $sensitive), 'text/csv; charset=UTF-8'];

        return $this->fileResponse($body, $mime, 'karyawan-'.now()->toDateString().($xlsx ? '.xlsx' : '.csv'));
    }

    /** Download a blank template (header + one example row) for bulk import. `?format=csv` for CSV, else xlsx. */
    public function importTemplate(Request $request, EmployeeImportExport $io): Response
    {
        abort_unless($request->user()->can('employee.create'), 403);

        $csv = $request->query('format') === 'csv';

        [$body, $mime] = $csv
            ? [$io->templateCsv(), 'text/csv; charset=UTF-8']
            : [$io->templateXlsx(), self::XLSX_MIME];

        return $this->fileResponse($body, $mime, 'template-karyawan.'.($csv ? 'csv' : 'xlsx'));
    }

    /** Bulk-create employees from an uploaded CSV/XLSX. Returns a per-row summary. */
    public function import(Request $request, EmployeeImportExport $io): JsonResponse
    {
        abort_unless($request->user()->can('employee.create'), 403);

        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx,xls'],
        ]);

        return response()->json($io->import($request->file('file')));
    }

    /** Build a binary file download response. */
    private function fileResponse(string $body, string $mime, string $filename): Response
    {
        return response($body, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Tenant-scoped base query: HR/admin see everything, managers see their subtree. */
    private function scopedQuery(Request $request, OrgTreeResolver $orgTree): Builder
    {
        $query = Employee::query();

        $user = $request->user();
        if (! $user->can('employee.create') && $user->employee_id) {
            $query->whereIn('id', $orgTree->subtreeIds($user->employee_id));
        }

        return $query;
    }

    /** Apply the free-text search + column filters shared by index and export. */
    private function applyFilters(Builder $query, Request $request): void
    {
        if ($search = trim((string) $request->query('search', ''))) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('employee_number', 'ilike', $like)
                    ->orWhere('full_name', 'ilike', $like)
                    ->orWhere('email', 'ilike', $like);
            });
        }

        foreach (['department_id', 'position_id', 'branch_id'] as $fk) {
            if ($request->filled($fk)) {
                $query->where($fk, (int) $request->query($fk));
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('employment_status')) {
            $query->where('employment_status', $request->query('employment_status'));
        }
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = Employee::create($request->validated());

        return (new EmployeeResource($employee))->response()->setStatusCode(201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        $this->authorize('view', $employee);

        return new EmployeeResource($employee->load(['department', 'position', 'manager']));
    }

    /** Upload/replace an employee's profile photo (multipart `photo`). */
    public function uploadPhoto(Request $request, Employee $employee, EmployeePhotoService $photos): EmployeeResource
    {
        abort_unless($request->user()->can('employee.update') || $request->user()->can('employee.create'), 403);

        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        return new EmployeeResource($photos->store($employee, $request->file('photo')));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $employee->update($request->validated());

        return new EmployeeResource($employee);
    }

    public function destroy(Employee $employee): Response
    {
        $this->authorize('delete', $employee);

        $employee->delete();

        return response()->noContent();
    }
}
