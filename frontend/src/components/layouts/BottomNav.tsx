import { NavLink } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { CalendarCheck, Clock, Contact, Home, IdCard, Menu, ScrollText } from 'lucide-react'
import { useAuthStore } from '@/stores/auth'
import { cn } from '@/lib/utils'

/** Mobile-only bottom tab bar. Hidden on lg+. "Menu" opens the full nav drawer. */
export function BottomNav({ onOpenMenu }: { onOpenMenu: () => void }) {
  const { t } = useTranslation()
  const permissions = useAuthStore((s) => s.permissions)
  const isSuper = useAuthStore((s) => s.user?.is_super_admin ?? false)
  const can = (p: string) => isSuper || permissions.includes(p)

  const canAttendance =
    can('attendance.clock') || can('attendance.view_own') || can('attendance.view_team') || can('attendance.view_any')
  const canLeave = can('leave.request') || can('leave.approve') || can('leave.view_team')

  const tabs = [
    { to: '/', label: t('nav.dashboard'), icon: Home, end: true },
    canAttendance
      ? { to: '/attendance', label: t('nav.attendance'), icon: Clock, end: false }
      : { to: '/directory', label: t('nav.directory'), icon: Contact, end: false },
    canLeave
      ? { to: '/leave', label: t('nav.leave'), icon: CalendarCheck, end: false }
      : { to: '/self-service', label: t('nav.self_service'), icon: IdCard, end: false },
    { to: '/my-payslips', label: t('nav.my_payslips'), icon: ScrollText, end: false },
  ]

  return (
    <nav className="border-border bg-card fixed inset-x-0 bottom-0 z-40 flex h-16 items-stretch border-t lg:hidden">
      {tabs.map((tab) => {
        const Icon = tab.icon
        return (
          <NavLink
            key={tab.to}
            to={tab.to}
            end={tab.end}
            className={({ isActive }) =>
              cn(
                'flex flex-1 flex-col items-center justify-center gap-1 text-[11px]',
                isActive ? 'text-primary font-medium' : 'text-muted-foreground',
              )
            }
          >
            <Icon className="h-5 w-5" />
            <span className="truncate">{tab.label}</span>
          </NavLink>
        )
      })}
      <button
        type="button"
        onClick={onOpenMenu}
        className="text-muted-foreground flex flex-1 flex-col items-center justify-center gap-1 text-[11px]"
      >
        <Menu className="h-5 w-5" />
        <span>{t('nav.menu')}</span>
      </button>
    </nav>
  )
}
