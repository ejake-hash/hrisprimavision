import { useEffect, useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { ChevronDown, LayoutGrid, Menu, PanelLeft, Plus, Search, Sparkles } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { NotificationBell } from '@/features/ess/NotificationBell'
import { useAuthStore } from '@/stores/auth'
import { Sidebar } from './Sidebar'
import { BottomNav } from './BottomNav'
import { NAV_GROUPS } from './nav'

const RAIL_KEY = 'pv-rail'

/** Label of the deepest nav item matching the current path (for the topbar title). */
function currentLabelKey(pathname: string): string | null {
  let best: string | null = null
  let bestLen = -1
  for (const group of NAV_GROUPS) {
    for (const item of group.items) {
      const matches = item.to === '/' ? pathname === '/' : pathname.startsWith(item.to)
      if (matches && item.to.length > bestLen) {
        best = item.labelKey
        bestLen = item.to.length
      }
    }
  }
  return best
}

export function AppLayout() {
  const { t } = useTranslation()
  const location = useLocation()
  const user = useAuthStore((s) => s.user)

  const [collapsed, setCollapsed] = useState(() => {
    try {
      return localStorage.getItem(RAIL_KEY) === '1'
    } catch {
      return false
    }
  })
  const [mobileOpen, setMobileOpen] = useState(false)

  useEffect(() => {
    try {
      localStorage.setItem(RAIL_KEY, collapsed ? '1' : '0')
    } catch {
      /* ignore */
    }
  }, [collapsed])

  // Close the mobile drawer whenever the route changes.
  useEffect(() => {
    setMobileOpen(false)
  }, [location.pathname])

  const labelKey = currentLabelKey(location.pathname)
  const initials = (user?.name ?? '?')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((p) => p[0])
    .join('')
    .toUpperCase()

  return (
    <div className="flex h-screen overflow-hidden">
      <Sidebar collapsed={collapsed} mobileOpen={mobileOpen} />

      {mobileOpen && (
        <div
          className="fixed inset-0 z-40 bg-black/50 lg:hidden"
          onClick={() => setMobileOpen(false)}
          aria-hidden="true"
        />
      )}

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="bg-card flex h-[62px] flex-none items-center gap-3 border-b px-3 sm:px-5">
          <Button
            variant="outline"
            size="icon"
            className="lg:hidden"
            onClick={() => setMobileOpen(true)}
            aria-label={t('nav.menu')}
          >
            <Menu className="h-[18px] w-[18px]" />
          </Button>
          <Button
            variant="outline"
            size="icon"
            className="hidden lg:flex"
            onClick={() => setCollapsed((v) => !v)}
            aria-label="Toggle sidebar"
          >
            <PanelLeft className="h-[18px] w-[18px]" />
          </Button>

          {/* Workspace switcher */}
          <div className="border-input hidden h-9 items-center gap-2 rounded-lg border px-3 text-sm font-semibold sm:flex">
            {t('topbar.workspace')}
            <ChevronDown className="text-muted-foreground/70 h-[15px] w-[15px]" />
          </div>

          {/* Search */}
          <label className="bg-secondary/50 border-input text-muted-foreground/80 ml-1 hidden h-[38px] max-w-[32vw] items-center gap-2.5 rounded-xl border px-3 md:flex md:w-[300px]">
            <Search className="h-4 w-4 shrink-0" />
            <input
              className="text-foreground w-full border-0 bg-transparent text-[13.5px] outline-none placeholder:text-current"
              placeholder={t('topbar.search_placeholder')}
            />
            <span className="border-input rounded-md border px-1.5 py-0.5 font-mono text-[11px]">⌘K</span>
          </label>

          <div className="flex-1" />

          {/* AI summarize */}
          <button className="text-accent-foreground bg-info-soft border-accent hidden h-9 items-center gap-2 rounded-xl border px-3.5 text-[13.5px] font-semibold sm:inline-flex">
            <Sparkles className="text-primary h-[18px] w-[18px]" />
            {t('topbar.summarize')}
          </button>
          <Button variant="ghost" size="icon" className="hidden sm:flex" aria-label={t('topbar.add')}>
            <Plus className="h-[18px] w-[18px]" />
          </Button>
          <NotificationBell />
          <Button variant="ghost" size="icon" className="hidden sm:flex" aria-label={t('topbar.apps')}>
            <LayoutGrid className="h-[18px] w-[18px]" />
          </Button>

          {/* User */}
          <div className="border-input flex h-10 items-center gap-2.5 rounded-xl border py-0.5 pr-3 pl-1">
            <span className="bg-secondary text-secondary-foreground grid h-8 w-8 shrink-0 place-items-center rounded-full text-xs font-bold">
              {initials}
            </span>
            <span className="hidden leading-tight sm:block">
              <span className="block text-[12.5px] font-semibold">{user?.name}</span>
              <span className="text-muted-foreground/70 block text-[11px]">
                {labelKey ? t(labelKey) : t('dashboard.title')}
              </span>
            </span>
          </div>
        </header>

        <main className="flex flex-1 flex-col overflow-y-auto p-4 pb-20 sm:p-6 lg:pb-6">
          <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col">
            <div className="flex-1">
              <Outlet />
            </div>
            <footer className="text-muted-foreground/60 mt-8 flex items-center justify-center gap-2 pt-4 text-[11px]">
            <span>Powered by</span>
            <img
              src="/brand/KSN_Logo.png"
              alt="Karya Sistem Nusantara"
              className="h-4 w-auto opacity-55 dark:hidden"
            />
            <img
              src="/brand/KSN_Putih.png"
              alt="Karya Sistem Nusantara"
              className="hidden h-4 w-auto opacity-70 dark:block"
            />
            </footer>
          </div>
        </main>
      </div>

      <BottomNav onOpenMenu={() => setMobileOpen(true)} />
    </div>
  )
}
