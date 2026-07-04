<?php

namespace App\Domains\Leave\Http\Controllers;

use App\Domains\Leave\Http\Resources\LeaveBalanceResource;
use App\Domains\Leave\Models\LeaveBalance;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeaveBalanceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $year = (int) ($request->query('year') ?: now()->year);

        $query = LeaveBalance::with('leaveType:id,code,name,paid')->where('year', $year);

        // Managers/HR may look up any employee; everyone else only their own balance.
        if ($user->can('leave.view_team') || $user->can('leavebalance.manage')) {
            if ($employeeId = $request->query('employee_id')) {
                $query->where('employee_id', $employeeId);
            }
        } else {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        return LeaveBalanceResource::collection($query->get());
    }
}
