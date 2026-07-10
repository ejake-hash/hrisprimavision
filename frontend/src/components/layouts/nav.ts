import type { ComponentType } from 'react'
import {
  BarChart3,
  Boxes,
  Building2,
  Calculator,
  CalendarCheck,
  CalendarClock,
  CalendarDays,
  ClipboardList,
  ClipboardPen,
  Clock,
  Coins,
  Contact,
  GraduationCap,
  Home,
  IdCard,
  Inbox,
  KeyRound,
  LayoutDashboard,
  Megaphone,
  Package,
  Receipt,
  Scale,
  ScrollText,
  Settings2,
  ShieldCheck,
  Shuffle,
  SlidersHorizontal,
  Target,
  UserPlus,
  Users,
  Wallet,
} from 'lucide-react'

export type NavIcon = ComponentType<{ className?: string }>

/** A single navigation entry. `permission` mirrors the router guard (string = one, array = any-of). */
export type NavItem = {
  to: string
  labelKey: string
  icon: NavIcon
  permission?: string | string[]
}

export type NavGroup = {
  labelKey: string
  items: NavItem[]
}

/** All modules grouped for the sidebar. Permissions match the router's RequirePermission guards exactly. */
export const NAV_GROUPS: NavGroup[] = [
  {
    labelKey: 'nav.group_general',
    items: [{ to: '/', labelKey: 'nav.dashboard', icon: Home }],
  },
  {
    labelKey: 'nav.group_people',
    items: [
      { to: '/employees', labelKey: 'nav.employees', icon: Users, permission: 'employee.view' },
      { to: '/lifecycle', labelKey: 'nav.lifecycle', icon: Shuffle, permission: 'employee.update' },
      { to: '/directory', labelKey: 'nav.directory', icon: Contact },
    ],
  },
  {
    labelKey: 'nav.group_payroll',
    items: [
      { to: '/payroll', labelKey: 'nav.payroll', icon: Wallet, permission: 'payroll.view' },
      { to: '/payroll/config', labelKey: 'nav.salary_config', icon: SlidersHorizontal, permission: 'payroll.configure' },
      { to: '/payroll/loans', labelKey: 'nav.loans', icon: Coins, permission: 'payroll.view' },
      { to: '/payroll/adjustments', labelKey: 'nav.adjustments', icon: Calculator, permission: 'payroll.view' },
      { to: '/payroll/minimum-wages', labelKey: 'nav.minimum_wages', icon: Scale, permission: 'payroll.view' },
    ],
  },
  {
    labelKey: 'nav.group_time',
    items: [
      {
        to: '/attendance',
        labelKey: 'nav.attendance',
        icon: Clock,
        permission: ['attendance.clock', 'attendance.view_own', 'attendance.view_team', 'attendance.view_any'],
      },
      {
        to: '/attendance/shifts',
        labelKey: 'nav.shifts',
        icon: CalendarClock,
        permission: ['attendance.clock', 'attendance.view_own', 'attendance.view_team', 'attendance.view_any'],
      },
      {
        to: '/leave',
        labelKey: 'nav.leave',
        icon: CalendarCheck,
        permission: ['leave.request', 'leave.approve', 'leave.view_team'],
      },
      {
        to: '/leave/calendar',
        labelKey: 'nav.leave_calendar',
        icon: CalendarDays,
        permission: ['leave.approve', 'leave.view_team'],
      },
    ],
  },
  {
    labelKey: 'nav.group_claims',
    items: [
      {
        to: '/reimbursement',
        labelKey: 'nav.reimbursement',
        icon: Receipt,
        permission: ['reimbursement.request', 'reimbursement.approve', 'reimbursement.pay'],
      },
      {
        to: '/approvals',
        labelKey: 'nav.approvals',
        icon: Inbox,
        permission: ['leave.approve', 'overtime.approve', 'reimbursement.approve', 'roster.approve'],
      },
    ],
  },
  {
    labelKey: 'nav.group_talent',
    items: [
      { to: '/recruitment', labelKey: 'nav.recruitment', icon: UserPlus, permission: 'recruitment.view' },
      { to: '/performance', labelKey: 'nav.performance', icon: Target, permission: 'performance.view' },
      { to: '/learning', labelKey: 'nav.learning', icon: GraduationCap, permission: 'learning.view' },
      { to: '/engagement', labelKey: 'nav.engagement', icon: Megaphone, permission: 'engagement.view' },
    ],
  },
  {
    labelKey: 'nav.group_analytics',
    items: [{ to: '/reporting', labelKey: 'nav.reporting', icon: BarChart3, permission: 'report.view' }],
  },
  {
    labelKey: 'nav.group_warehouse',
    items: [
      { to: '/warehouse/dashboard', labelKey: 'nav.warehouse_dashboard', icon: LayoutDashboard, permission: 'warehouse.view' },
      { to: '/warehouse', labelKey: 'nav.warehouse_master', icon: Package, permission: 'warehouse.view' },
      { to: '/warehouse/stock', labelKey: 'nav.warehouse_stock', icon: Boxes, permission: 'warehouse.view' },
      { to: '/warehouse/procurement', labelKey: 'nav.warehouse_procurement', icon: ClipboardList, permission: 'warehouse.view' },
      {
        to: '/warehouse/requests',
        labelKey: 'nav.warehouse_requests',
        icon: ClipboardPen,
        permission: ['warehouse.request', 'warehouse.approve', 'warehouse.manage'],
      },
    ],
  },
  {
    labelKey: 'nav.group_ess',
    items: [
      { to: '/self-service', labelKey: 'nav.self_service', icon: IdCard },
      { to: '/my-payslips', labelKey: 'nav.my_payslips', icon: ScrollText },
    ],
  },
  {
    labelKey: 'nav.group_settings',
    items: [
      { to: '/settings/org', labelKey: 'nav.org', icon: Building2, permission: 'master.manage' },
      { to: '/settings/rules', labelKey: 'nav.settings_rules', icon: Settings2, permission: 'company.configure' },
      { to: '/employees/accounts', labelKey: 'nav.accounts', icon: KeyRound, permission: 'user.manage' },
      { to: '/settings/roles', labelKey: 'nav.roles', icon: ShieldCheck, permission: 'role.manage' },
    ],
  },
]

/**
 * Items whose path is a prefix of another item's path need NavLink `end` so that, e.g.,
 * "/payroll" is not highlighted while on "/payroll/config".
 */
export const END_MATCH: ReadonlySet<string> = new Set(
  NAV_GROUPS.flatMap((g) => g.items)
    .filter(
      (it) =>
        it.to === '/' ||
        NAV_GROUPS.some((g) => g.items.some((i) => i.to !== it.to && i.to.startsWith(`${it.to}/`))),
    )
    .map((it) => it.to),
)
