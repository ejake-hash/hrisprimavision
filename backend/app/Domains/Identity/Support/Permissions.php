<?php

namespace App\Domains\Identity\Support;

/**
 * The granular permission catalog and the tenant-scoped role → permission map.
 * Super Admin is NOT a spatie role — it is any user with a null tenant_id and is
 * granted everything via a Gate::before hook (see AppServiceProvider).
 */
class Permissions
{
    /** All permissions (module.action), created globally (guard: web). */
    public const ALL = [
        'employee.view', 'employee.create', 'employee.update', 'employee.delete', 'employee.view_salary', 'employee.export',
        'payroll.view', 'payroll.configure', 'payroll.run', 'payroll.approve', 'payroll.lock', 'payroll.disburse',
        'payslip.view_own', 'payslip.view_any',
        'attendance.view_own', 'attendance.view_team', 'attendance.view_any', 'attendance.clock', 'attendance.correct', 'attendance.export',
        'overtime.request', 'overtime.approve',
        'leave.request', 'leave.approve', 'leave.configure', 'leave.view_team',
        'leavebalance.manage',
        'reimbursement.request', 'reimbursement.approve', 'reimbursement.pay', 'reimbursement.configure',
        'loan.request', 'loan.approve',
        'approval.act', 'approval.delegate', 'approval.configure',
        'report.view', 'report.export', 'report.sipp', 'report.pph21',
        'recruitment.view', 'recruitment.manage',
        'performance.view', 'performance.manage', 'performance.review',
        'learning.view', 'learning.manage',
        'engagement.view', 'engagement.manage',
        'master.manage',
        'warehouse.view', 'warehouse.manage', 'warehouse.request', 'warehouse.approve',
        'company.configure', 'company.billing',
        'user.manage', 'role.manage',
        'audit.view',
        'ai.use', 'ai.configure',
        'twofactor.manage',
    ];

    /** Tenant-scoped roles. '*' = every permission in ALL (Company Admin / Owner). */
    public const ROLES = [
        'company_admin' => ['*'],

        'hr_admin' => [
            'employee.view', 'employee.create', 'employee.update', 'employee.delete', 'employee.view_salary', 'employee.export',
            'payroll.view', 'payroll.configure', 'payroll.run',
            'payslip.view_any',
            'attendance.view_any', 'attendance.view_team', 'attendance.correct', 'attendance.export',
            'overtime.approve',
            'leave.approve', 'leave.configure', 'leave.view_team', 'leavebalance.manage',
            'reimbursement.approve', 'reimbursement.configure',
            'loan.approve',
            'approval.act', 'approval.configure',
            'report.view', 'report.export', 'report.sipp', 'report.pph21',
            'recruitment.view', 'recruitment.manage',
            'performance.view', 'performance.manage', 'performance.review',
            'learning.view', 'learning.manage',
            'engagement.view', 'engagement.manage',
            'master.manage', 'user.manage', 'audit.view', 'ai.use', 'twofactor.manage',
            'warehouse.view', 'warehouse.manage', 'warehouse.approve',
        ],

        'finance' => [
            'payroll.view', 'payroll.approve', 'payroll.lock', 'payroll.disburse',
            'reimbursement.approve', 'reimbursement.pay', 'loan.approve',
            'employee.view_salary', 'payslip.view_any',
            'report.view', 'report.export', 'report.sipp', 'report.pph21',
            'approval.act', 'ai.use', 'twofactor.manage',
            'warehouse.view', 'warehouse.approve',
        ],

        'manager' => [
            'employee.view',
            'payslip.view_own', 'attendance.view_own', 'attendance.clock',
            'leave.request', 'overtime.request', 'reimbursement.request', 'loan.request',
            'attendance.view_team', 'leave.approve', 'leave.view_team', 'overtime.approve', 'reimbursement.approve',
            'approval.act', 'approval.delegate',
            'recruitment.view', 'performance.view', 'performance.review',
            'learning.view', 'engagement.view',
            'ai.use', 'twofactor.manage',
            'warehouse.view', 'warehouse.request', 'warehouse.approve',
        ],

        'employee' => [
            'payslip.view_own', 'attendance.view_own', 'attendance.clock',
            'leave.request', 'overtime.request', 'reimbursement.request', 'loan.request',
            'performance.view', 'learning.view', 'engagement.view',
            'ai.use', 'twofactor.manage', 'warehouse.request',
        ],
    ];
}
