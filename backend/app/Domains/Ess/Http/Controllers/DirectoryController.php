<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Employee directory (FR-ESS-8): a company contact list for every staff member. Exposes only
 * non-sensitive contact/org fields — never NIK/NPWP/salary/address. Alma mater and social links
 * are tenant-defined attributes read from the whitelisted `custom_fields` bag (never the whole
 * blob, which may hold sensitive tenant data).
 */
class DirectoryController extends Controller
{
    /** Social platforms surfaced in the directory, in display order. */
    private const SOCIAL_PLATFORMS = ['instagram', 'tiktok'];

    public function index(Request $request): JsonResponse
    {
        $query = Employee::query()
            ->where('status', 'active')
            ->with(['department:id,name', 'position:id,title', 'branch:id,name'])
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
                'branch' => $e->branch?->name,
                'photo_url' => $e->photoUrl(),
                'almamater' => $this->almamater($e->custom_fields),
                'social' => $this->social($e->custom_fields),
            ]),
        ]);
    }

    /** Alma mater / school — accepts a few common tenant key spellings. */
    private function almamater(?array $customFields): ?string
    {
        foreach (['almamater', 'alma_mater', 'education', 'universitas'] as $key) {
            if (! empty($customFields[$key])) {
                return (string) $customFields[$key];
            }
        }

        return null;
    }

    /**
     * Whitelisted social handles/links. Accepts platform keys either at the top level of
     * custom_fields or nested under a `social` object. Returns a platform => value map.
     */
    private function social(?array $customFields): array
    {
        $nested = is_array($customFields['social'] ?? null) ? $customFields['social'] : [];
        $out = [];

        foreach (self::SOCIAL_PLATFORMS as $platform) {
            $value = $customFields[$platform] ?? $nested[$platform] ?? null;
            if (! empty($value)) {
                $out[$platform] = (string) $value;
            }
        }

        return $out;
    }
}
