import { createBrowserRouter, RouterProvider } from 'react-router-dom'
import { RequireAuth } from '@/components/RequireAuth'
import { RequirePermission } from '@/components/RequirePermission'
import { AppLayout } from '@/components/layouts/AppLayout'
import { LoginPage } from '@/features/auth/LoginPage'
import { ChangePasswordPage } from '@/features/auth/ChangePasswordPage'
import { HomePage } from '@/pages/HomePage'
import { EmployeesPage } from '@/features/employees/EmployeesPage'
import { EmployeeAccountsPage } from '@/features/employees/EmployeeAccountsPage'
import { WarehouseMasterPage } from '@/features/warehouse/WarehouseMasterPage'
import { StockPage } from '@/features/warehouse/StockPage'
import { ProcurementPage } from '@/features/warehouse/ProcurementPage'
import { ItemRequestsPage } from '@/features/warehouse/ItemRequestsPage'
import { WarehouseDashboardPage } from '@/features/warehouse/WarehouseDashboardPage'
import { RolesPage } from '@/features/identity/RolesPage'
import { OrgPage } from '@/features/org/OrgPage'
import { SettingsPage } from '@/features/settings/SettingsPage'
import { PayrollRunsPage } from '@/features/payroll/PayrollRunsPage'
import { PayrollRunDetailPage } from '@/features/payroll/PayrollRunDetailPage'
import { SalaryConfigPage } from '@/features/payroll/SalaryConfigPage'
import { LoansPage } from '@/features/payroll/LoansPage'
import { MinimumWagesPage } from '@/features/payroll/MinimumWagesPage'
import { AdjustmentsPage } from '@/features/payroll/AdjustmentsPage'
import { LeavePage } from '@/features/leave/LeavePage'
import { AttendancePage } from '@/features/attendance/AttendancePage'
import { ShiftsPage } from '@/features/attendance/ShiftsPage'
import { ReimbursementPage } from '@/features/reimbursement/ReimbursementPage'
import { ReportingPage } from '@/features/reporting/ReportingPage'
import { ApprovalsInboxPage } from '@/features/ess/ApprovalsInboxPage'
import { SelfServicePage } from '@/features/ess/SelfServicePage'
import { MyPayslipsPage } from '@/features/ess/MyPayslipsPage'
import { DirectoryPage } from '@/features/ess/DirectoryPage'
import { LeaveCalendarPage } from '@/features/leave/LeaveCalendarPage'
import { LifecyclePage } from '@/features/lifecycle/LifecyclePage'
import { RecruitmentPage } from '@/features/recruitment/RecruitmentPage'
import { PerformancePage } from '@/features/performance/PerformancePage'
import { EngagementPage } from '@/features/engagement/EngagementPage'
import { LearningPage } from '@/features/learning/LearningPage'

const router = createBrowserRouter([
  { path: '/login', element: <LoginPage /> },
  {
    element: <RequireAuth />,
    children: [
      {
        element: <AppLayout />,
        children: [
          { path: '/', element: <HomePage /> },
          { path: '/self-service', element: <SelfServicePage /> },
          { path: '/my-payslips', element: <MyPayslipsPage /> },
          { path: '/directory', element: <DirectoryPage /> },
          { path: '/change-password', element: <ChangePasswordPage /> },
          {
            element: <RequirePermission permission="employee.view" />,
            children: [{ path: '/employees', element: <EmployeesPage /> }],
          },
          {
            element: <RequirePermission permission="user.manage" />,
            children: [{ path: '/employees/accounts', element: <EmployeeAccountsPage /> }],
          },
          {
            element: <RequirePermission permission="employee.update" />,
            children: [{ path: '/lifecycle', element: <LifecyclePage /> }],
          },
          {
            element: <RequirePermission permission="payroll.view" />,
            children: [
              { path: '/payroll', element: <PayrollRunsPage /> },
              { path: '/payroll/runs/:runId', element: <PayrollRunDetailPage /> },
              { path: '/payroll/loans', element: <LoansPage /> },
              { path: '/payroll/minimum-wages', element: <MinimumWagesPage /> },
              { path: '/payroll/adjustments', element: <AdjustmentsPage /> },
            ],
          },
          {
            element: <RequirePermission permission="payroll.configure" />,
            children: [{ path: '/payroll/config', element: <SalaryConfigPage /> }],
          },
          {
            element: <RequirePermission permission={['leave.request', 'leave.approve', 'leave.view_team']} />,
            children: [{ path: '/leave', element: <LeavePage /> }],
          },
          {
            element: <RequirePermission permission={['leave.approve', 'leave.view_team']} />,
            children: [{ path: '/leave/calendar', element: <LeaveCalendarPage /> }],
          },
          {
            element: <RequirePermission permission={['attendance.clock', 'attendance.view_own', 'attendance.view_team', 'attendance.view_any']} />,
            children: [
              { path: '/attendance', element: <AttendancePage /> },
              { path: '/attendance/shifts', element: <ShiftsPage /> },
            ],
          },
          {
            element: <RequirePermission permission={['reimbursement.request', 'reimbursement.approve', 'reimbursement.pay']} />,
            children: [{ path: '/reimbursement', element: <ReimbursementPage /> }],
          },
          {
            element: <RequirePermission permission="report.view" />,
            children: [{ path: '/reporting', element: <ReportingPage /> }],
          },
          {
            element: <RequirePermission permission="warehouse.view" />,
            children: [
              { path: '/warehouse', element: <WarehouseMasterPage /> },
              { path: '/warehouse/dashboard', element: <WarehouseDashboardPage /> },
              { path: '/warehouse/stock', element: <StockPage /> },
              { path: '/warehouse/procurement', element: <ProcurementPage /> },
            ],
          },
          {
            element: <RequirePermission permission={['warehouse.request', 'warehouse.approve', 'warehouse.manage']} />,
            children: [{ path: '/warehouse/requests', element: <ItemRequestsPage /> }],
          },
          {
            element: <RequirePermission permission="role.manage" />,
            children: [{ path: '/settings/roles', element: <RolesPage /> }],
          },
          {
            element: <RequirePermission permission="master.manage" />,
            children: [{ path: '/settings/org', element: <OrgPage /> }],
          },
          {
            element: <RequirePermission permission="company.configure" />,
            children: [{ path: '/settings/rules', element: <SettingsPage /> }],
          },
          {
            element: <RequirePermission permission="recruitment.view" />,
            children: [{ path: '/recruitment', element: <RecruitmentPage /> }],
          },
          {
            element: <RequirePermission permission="performance.view" />,
            children: [{ path: '/performance', element: <PerformancePage /> }],
          },
          {
            element: <RequirePermission permission="engagement.view" />,
            children: [{ path: '/engagement', element: <EngagementPage /> }],
          },
          {
            element: <RequirePermission permission="learning.view" />,
            children: [{ path: '/learning', element: <LearningPage /> }],
          },
          {
            element: <RequirePermission permission={['leave.approve', 'overtime.approve', 'reimbursement.approve', 'roster.approve']} />,
            children: [{ path: '/approvals', element: <ApprovalsInboxPage /> }],
          },
        ],
      },
    ],
  },
])

export function AppRouter() {
  return <RouterProvider router={router} />
}
