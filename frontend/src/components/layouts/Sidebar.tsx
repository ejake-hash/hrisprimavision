import { NavLink } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { KeyRound, LogOut } from 'lucide-react'
import { useAuthStore } from '@/stores/auth'
import { useLogout } from '@/features/auth/api'
import { cn } from '@/lib/utils'
import { END_MATCH, NAV_GROUPS, type NavItem } from './nav'

function initials(name?: string | null): string {
  if (!name) return '?'
  const parts = name.trim().split(/\s+/)
  const a = parts[0]?.[0] ?? ''
  const b = parts[1]?.[0] ?? ''
  return (a + b).toUpperCase() || '?'
}

const itemBase =
  'group relative flex h-[38px] items-center gap-3 rounded-lg px-3 text-[13.5px] transition-colors'
const itemInactive = 'text-muted-foreground hover:bg-secondary/60 hover:text-foreground'
const itemActive = 'bg-accent font-semibold text-accent-foreground'

export function Sidebar({ collapsed, mobileOpen }: { collapsed: boolean; mobileOpen: boolean }) {
  const { t } = useTranslation()
  const user = useAuthStore((s) => s.user)
  const roles = useAuthStore((s) => s.roles)
  const permissions = useAuthStore((s) => s.permissions)
  const isSuper = useAuthStore((s) => s.user?.is_super_admin ?? false)
  const logout = useLogout()

  const can = (permission?: string | string[]) => {
    if (!permission) return true
    if (isSuper) return true
    const required = Array.isArray(permission) ? permission : [permission]
    return required.some((p) => permissions.includes(p))
  }

  const renderItem = (item: NavItem) => {
    const Icon = item.icon
    const label = t(item.labelKey)
    return (
      <NavLink
        key={item.to}
        to={item.to}
        end={END_MATCH.has(item.to)}
        title={collapsed ? label : undefined}
        className={({ isActive }) =>
          cn(itemBase, isActive ? itemActive : itemInactive, collapsed && 'lg:justify-center lg:px-0')
        }
      >
        {({ isActive }) => (
          <>
            {isActive && (
              <span
                className={cn(
                  'bg-primary absolute top-2 bottom-2 left-0 w-[3px] rounded-r',
                  collapsed && 'lg:hidden',
                )}
              />
            )}
            <Icon
              className={cn(
                'h-[18px] w-[18px] shrink-0',
                isActive ? 'text-primary' : 'text-muted-foreground/70 group-hover:text-muted-foreground',
              )}
            />
            <span className={cn('truncate', collapsed && 'lg:hidden')}>{label}</span>
          </>
        )}
      </NavLink>
    )
  }

  const roleLabel = roles[0]?.replace(/_/g, ' ') ?? (isSuper ? 'Super Admin' : '—')

  return (
    <aside
      className={cn(
        'fixed inset-y-0 left-0 z-50 flex w-[250px] flex-col border-r bg-card transition-[transform,width] duration-200 lg:static',
        collapsed ? 'lg:w-[70px]' : 'lg:w-[250px]',
        mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
      )}
    >
      {/* Brand */}
      <div className="flex h-[62px] items-center gap-2.5 border-b px-4">
        <div
          className="grid h-[34px] w-[34px] shrink-0 place-items-center rounded-[10px] text-white shadow-[0_4px_10px_rgba(45,130,227,0.28)]"
          style={{ background: 'linear-gradient(150deg,#3E93F0,#2372D6)' }}
        >
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path
              d="M6.5 15.5a3.5 3.5 0 0 1 .4-6.98A4.5 4.5 0 0 1 15.8 8.6a3.2 3.2 0 0 1 1.7 6.9z"
              fill="#fff"
            />
            <circle cx="16.5" cy="7.5" r="2.6" fill="#BFDBFB" />
          </svg>
        </div>
        <div className={cn('flex min-w-0 flex-col leading-tight', collapsed && 'lg:hidden')}>
          <span className="truncate text-sm font-semibold">{t('app.name')}</span>
          <span className="text-[11px] text-muted-foreground">{t('app.tagline')}</span>
        </div>
      </div>

      {/* Nav */}
      <nav className="flex-1 overflow-y-auto overflow-x-hidden px-2 py-2" aria-label={t('nav.dashboard')}>
        {NAV_GROUPS.map((group, idx) => {
          const items = group.items.filter((it) => can(it.permission))
          if (items.length === 0) return null
          return (
            <div
              key={group.labelKey}
              className={cn(idx > 0 && collapsed && 'lg:mt-2 lg:border-t lg:border-border/60 lg:pt-2')}
            >
              <p
                className={cn(
                  'px-3 pt-4 pb-1 text-[10.5px] font-semibold uppercase tracking-wider text-muted-foreground/70',
                  collapsed && 'lg:hidden',
                )}
              >
                {t(group.labelKey)}
              </p>
              <div className="flex flex-col gap-0.5">{items.map(renderItem)}</div>
            </div>
          )
        })}
      </nav>

      {/* Footer */}
      <div className="mt-auto border-t p-2">
        <div className="flex items-center gap-2.5 rounded-md px-2 py-1.5">
          <div className="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-muted text-xs font-semibold text-muted-foreground">
            {initials(user?.name)}
          </div>
          <div className={cn('min-w-0 leading-tight', collapsed && 'lg:hidden')}>
            <p className="truncate text-sm font-medium">{user?.name}</p>
            <p className="truncate text-[11px] capitalize text-muted-foreground">{roleLabel}</p>
          </div>
        </div>

        <NavLink
          to="/change-password"
          title={collapsed ? t('nav.change_password') : undefined}
          className={({ isActive }) =>
            cn(itemBase, isActive ? itemActive : itemInactive, 'mt-0.5', collapsed && 'lg:justify-center lg:px-0')
          }
        >
          <KeyRound className="h-[18px] w-[18px] shrink-0" />
          <span className={cn('truncate', collapsed && 'lg:hidden')}>{t('nav.change_password')}</span>
        </NavLink>

        <button
          type="button"
          onClick={() => logout.mutate()}
          disabled={logout.isPending}
          title={collapsed ? t('auth.logout') : undefined}
          className={cn(
            itemBase,
            'w-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive',
            collapsed && 'lg:justify-center lg:px-0',
          )}
        >
          <LogOut className="h-[18px] w-[18px] shrink-0" />
          <span className={cn('truncate', collapsed && 'lg:hidden')}>{t('auth.logout')}</span>
        </button>
      </div>
    </aside>
  )
}
