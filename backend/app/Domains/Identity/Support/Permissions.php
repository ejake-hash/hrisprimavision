<?php

namespace App\Domains\Identity\Support;

/**
 * The granular permission catalog and the tenant-scoped role → permission map.
 * Super Admin is NOT a spatie role — it is any user with a null tenant_id and is
 * granted everything via a Gate::before hook (see AppServiceProvider).
 *
 * ROLES here are the DEFAULTS applied when a tenant is first provisioned. After
 * that, each tenant's roles are editable in-app via the Role & Access module
 * (RoleController), and reprovision only re-syncs on --force so edits aren't lost.
 */
class Permissions
{
    /** All permissions (module.action), created globally (guard: web). */
    public const ALL = [
        'employee.view', 'employee.create', 'employee.update', 'employee.delete', 'employee.view_salary', 'employee.export',
        'payroll.view', 'payroll.configure', 'payroll.run', 'payroll.approve', 'payroll.lock', 'payroll.disburse',
        'payslip.view_own', 'payslip.view_any',
        'attendance.view_own', 'attendance.view_team', 'attendance.view_any', 'attendance.clock', 'attendance.correct', 'attendance.export',
        'roster.propose', 'roster.approve', 'roster.view_any',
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

    /**
     * Tenant-scoped role DEFAULTS. '*' = every permission in ALL (Company Admin / Owner).
     * Roles are FUNCTIONAL and composable — a person gets the base `employee` role (ESS)
     * PLUS their function role(s). Function roles therefore omit ESS self-service perms.
     *
     * Separation of duties per the org: HR/HCM handles people (recruitment, employees,
     * KPI, leave, learning, shift, attendance/overtime recap) but NO money; Finance owns
     * payroll/kasbon/reimbursement/payment + salary visibility; GA (Umum) manages the
     * warehouse (payment stays with Finance).
     */
    public const ROLES = [
        // Direktur / Owner — everything, including payroll.lock.
        'company_admin' => ['*'],

        // HR / HCM — people & attendance recap; NO payroll/salary/kasbon/reimbursement/warehouse.
        'hr_admin' => [
            'employee.view', 'employee.create', 'employee.update', 'employee.delete', 'employee.view_salary', 'employee.export',
            'attendance.view_any', 'attendance.view_team', 'attendance.correct', 'attendance.export',
            'roster.view_any', 'roster.propose',
            'overtime.approve',
            'leave.approve', 'leave.configure', 'leave.view_team', 'leavebalance.manage',
            'recruitment.view', 'recruitment.manage',
            'performance.view', 'performance.manage', 'performance.review',
            'learning.view', 'learning.manage',
            'engagement.view', 'engagement.manage',
            'report.view', 'report.export', // headcount/turnover only — payroll-cost is gated by payroll.view
            'master.manage', 'user.manage', 'audit.view',
            'approval.act', 'ai.use', 'twofactor.manage',
        ],

        // Keuangan (Finance) — full payroll + kasbon + reimbursement + payment + salary visibility.
        // payroll.lock is intentionally withheld (Direktur/company_admin only).
        'finance' => [
            'employee.view', 'employee.view_salary',
            'payroll.view', 'payroll.configure', 'payroll.run', 'payroll.approve', 'payroll.disburse',
            'payslip.view_any',
            'reimbursement.approve', 'reimbursement.pay', 'reimbursement.configure',
            'loan.approve',
            'report.view', 'report.export', 'report.sipp', 'report.pph21',
            'warehouse.view', // visibility for procurement payment context
            'approval.act', 'ai.use', 'twofactor.manage',
        ],

        // GA (bidang Umum) — warehouse management; payment stays with Finance.
        'ga' => [
            'warehouse.view', 'warehouse.manage', 'warehouse.approve', 'warehouse.request',
            'ai.use', 'twofactor.manage',
        ],

        // Atasan / Kepala (line manager) — approve team leave/overtime/reimbursement validity;
        // Finance pays. No warehouse management (only request).
        'manager' => [
            'employee.view',
            'payslip.view_own', 'attendance.view_own', 'attendance.clock',
            'leave.request', 'overtime.request', 'reimbursement.request', 'loan.request',
            'attendance.view_team', 'leave.approve', 'leave.view_team', 'overtime.approve', 'reimbursement.approve',
            'roster.propose',
            'approval.act', 'approval.delegate',
            'recruitment.view', 'performance.view', 'performance.review',
            'learning.view', 'engagement.view',
            'ai.use', 'twofactor.manage', 'warehouse.request',
        ],

        // Pelaksana / Karyawan — ESS self-service only.
        'employee' => [
            'payslip.view_own', 'attendance.view_own', 'attendance.clock',
            'leave.request', 'overtime.request', 'reimbursement.request', 'loan.request',
            'performance.view', 'learning.view', 'engagement.view',
            'ai.use', 'twofactor.manage', 'warehouse.request',
        ],
    ];

    /**
     * UI metadata for the Role & Access module: ordered groups → [permission => Indonesian label].
     * Every permission in ALL appears exactly once. Consumed by RoleController::permissions().
     */
    public const GROUPS = [
        'employee' => ['label' => 'Karyawan / Core HR', 'items' => [
            'employee.view' => 'Lihat karyawan',
            'employee.create' => 'Tambah karyawan',
            'employee.update' => 'Ubah karyawan',
            'employee.delete' => 'Hapus karyawan',
            'employee.view_salary' => 'Lihat data sensitif (NIK/NPWP)',
            'employee.export' => 'Ekspor data karyawan',
        ]],
        'payroll' => ['label' => 'Penggajian', 'items' => [
            'payroll.view' => 'Lihat payroll & nominal gaji',
            'payroll.configure' => 'Konfigurasi komponen gaji',
            'payroll.run' => 'Jalankan payroll',
            'payroll.approve' => 'Setujui payroll',
            'payroll.lock' => 'Kunci payroll',
            'payroll.disburse' => 'Cairkan gaji (disbursement)',
        ]],
        'payslip' => ['label' => 'Slip Gaji', 'items' => [
            'payslip.view_own' => 'Lihat slip gaji sendiri',
            'payslip.view_any' => 'Lihat slip gaji semua karyawan',
        ]],
        'attendance' => ['label' => 'Absensi', 'items' => [
            'attendance.view_own' => 'Lihat absensi sendiri',
            'attendance.view_team' => 'Lihat absensi tim',
            'attendance.view_any' => 'Lihat absensi semua',
            'attendance.clock' => 'Absen masuk/keluar',
            'attendance.correct' => 'Koreksi absensi',
            'attendance.export' => 'Ekspor absensi',
        ]],
        'roster' => ['label' => 'Jadwal Shift', 'items' => [
            'roster.propose' => 'Ajukan jadwal shift unit',
            'roster.approve' => 'Setujui jadwal shift',
            'roster.view_any' => 'Lihat semua jadwal shift',
        ]],
        'overtime' => ['label' => 'Lembur', 'items' => [
            'overtime.request' => 'Ajukan lembur',
            'overtime.approve' => 'Setujui lembur',
        ]],
        'leave' => ['label' => 'Cuti', 'items' => [
            'leave.request' => 'Ajukan cuti',
            'leave.approve' => 'Setujui cuti',
            'leave.configure' => 'Konfigurasi jenis cuti',
            'leave.view_team' => 'Lihat cuti tim',
            'leavebalance.manage' => 'Kelola saldo cuti',
        ]],
        'reimbursement' => ['label' => 'Reimbursement', 'items' => [
            'reimbursement.request' => 'Ajukan reimbursement',
            'reimbursement.approve' => 'Setujui reimbursement',
            'reimbursement.pay' => 'Bayar reimbursement',
            'reimbursement.configure' => 'Konfigurasi kategori',
        ]],
        'loan' => ['label' => 'Kasbon', 'items' => [
            'loan.request' => 'Ajukan kasbon',
            'loan.approve' => 'Setujui kasbon',
        ]],
        'approval' => ['label' => 'Persetujuan', 'items' => [
            'approval.act' => 'Bertindak pada persetujuan',
            'approval.delegate' => 'Delegasikan persetujuan',
            'approval.configure' => 'Konfigurasi alur persetujuan',
        ]],
        'report' => ['label' => 'Laporan & Analitik', 'items' => [
            'report.view' => 'Lihat laporan (headcount, turnover)',
            'report.export' => 'Ekspor laporan',
            'report.sipp' => 'Laporan SIPP BPJS',
            'report.pph21' => 'Laporan PPh21',
        ]],
        'recruitment' => ['label' => 'Rekrutmen', 'items' => [
            'recruitment.view' => 'Lihat rekrutmen',
            'recruitment.manage' => 'Kelola rekrutmen',
        ]],
        'performance' => ['label' => 'Kinerja / KPI', 'items' => [
            'performance.view' => 'Lihat kinerja',
            'performance.manage' => 'Kelola siklus & goal',
            'performance.review' => 'Lakukan review',
        ]],
        'learning' => ['label' => 'Pembelajaran', 'items' => [
            'learning.view' => 'Lihat pembelajaran',
            'learning.manage' => 'Kelola kursus',
        ]],
        'engagement' => ['label' => 'Engagement', 'items' => [
            'engagement.view' => 'Lihat pengumuman',
            'engagement.manage' => 'Kelola pengumuman & e-sign',
        ]],
        'warehouse' => ['label' => 'Gudang Umum', 'items' => [
            'warehouse.view' => 'Lihat gudang',
            'warehouse.manage' => 'Kelola gudang & stok',
            'warehouse.request' => 'Ajukan permintaan barang',
            'warehouse.approve' => 'Setujui PO & permintaan',
        ]],
        'company' => ['label' => 'Perusahaan', 'items' => [
            'master.manage' => 'Kelola data master',
            'company.configure' => 'Konfigurasi perusahaan',
            'company.billing' => 'Tagihan / billing',
        ]],
        'admin' => ['label' => 'Administrasi Sistem', 'items' => [
            'user.manage' => 'Kelola akun pengguna',
            'role.manage' => 'Kelola peran & hak akses',
            'audit.view' => 'Lihat audit log',
        ]],
        'misc' => ['label' => 'AI & Keamanan', 'items' => [
            'ai.use' => 'Gunakan asisten AI',
            'ai.configure' => 'Konfigurasi AI',
            'twofactor.manage' => 'Kelola autentikasi 2 faktor',
        ]],
    ];

    /** Roles that cannot be deleted or renamed via the Role module (structural). */
    public const PROTECTED_ROLES = ['company_admin', 'employee'];
}
