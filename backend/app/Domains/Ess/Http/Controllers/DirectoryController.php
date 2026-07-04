<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Employee directory (FR-ESS-8): a company contact list for every staff member. Exposes only
 * non-sensitive contact/org fields — never NIK/NPWP/salary/address.
 */
class DirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Employee::query()
            ->where('status', 'active')
            ->with(['department:id,name', 'position:id,title'])
            ->orderBy('full_name');

        if ($search = $request->query('q')) {
            $query->where('full_name', 'ilike', "%{$search}%");
        }

        return response()->json([
            'data' => $query->get()->map(fn (Employee $e) => [
                'id' => $e->id,
                'employee_number' => $e->employee_number,
                'full_name' => $e->full_name,
                'email' => $e->email,
                'phone' => $e->phone,
                'department' => $e->department?->name,
                'position' => $e->position?->title,
                'photo_path' => $e->photo_path,
            ]),
        ]);
    }
}
