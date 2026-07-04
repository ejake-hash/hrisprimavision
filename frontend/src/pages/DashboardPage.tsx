import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import {
  ArrowRight,
  BarChart3,
  CalendarCheck,
  Clock,
  IdCard,
  Package,
  Receipt,
  Shuffle,
  TriangleAlert,
  Users,
  Wallet,
} from 'lucide-react'
import { useAuthStore } from '@/stores/auth'
import { useCan } from '@/lib/can'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { useHeadcount, type Breakdown, type DeptBreakdown } from '@/features/reporting/api'
import { useAnnouncements } from '@/features/engagement/api'
import { useLeaveBalances } from '@/features/leave/api'
import { useUnreadCount } from '@/features/ess/api'

const CHART = ['#2D82E3', '#17A6B8', '#6366F1', '#E0992E', '#8CA0B3']

const LABELS: Record<string, string> = {
  permanent: 'Tetap', contract: 'Kontrak', probation: 'Probation', intern: 'Magang', outsource: 'Outsourced',
  f: 'Perempuan', m: 'Laki-laki', male: 'Laki-laki', female: 'Perempuan',
}
const lbl = (s: string) => LABELS[s] ?? LABELS[s?.toLowerCase?.()] ?? s

function greetingKey(h: number) {
  return h < 11 ? 'staff.morning' : h < 15 ? 'staff.afternoon' : h < 18 ? 'staff.evening' : 'staff.night'
}

/** Card header matching the artifact: title on the left, optional "Total N" on the right. */
function KpiHeader({ title, total }: { title: string; total?: number }) {
  const { t } = useTranslation()
  return (
    <CardHeader className="flex flex-row items-center gap-2 pb-2">
      <CardTitle className="text-[13.5px]">{title}</CardTitle>
      {total != null && (
        <span className="text-muted-foreground ml-auto text-[11.5px]">
          {t('dashboard.total')} <b className="text-foreground tabular-nums">{total}</b>
        </span>
      )}
    </CardHeader>
  )
}

function StackedMeter({ items }: { items: Breakdown[] }) {
  const total = items.reduce((s, i) => s + i.count, 0) || 1
  return (
    <div className="space-y-3">
      <div className="bg-card flex h-2.5 gap-0.5 overflow-hidden rounded-full">
        {items.map((it, i) => (
          <span key={it.label} style={{ width: `${(it.count / total) * 100}%`, background: CHART[i % CHART.length] }} className="rounded-sm" />
        ))}
      </div>
      <div className="space-y-2">
        {items.map((it, i) => (
          <div key={it.label} className="flex items-center gap-2 text-sm">
            <span className="h-2.5 w-2.5 flex-none rounded-sm" style={{ background: CHART[i % CHART.length] }} />
            <span className="text-muted-foreground truncate">{lbl(it.label)}</span>
            <span className="ml-auto font-semibold tabular-nums">{it.count}</span>
            <span className="text-muted-foreground w-11 text-right text-xs tabular-nums">{((it.count / total) * 100).toFixed(1)}%</span>
          </div>
        ))}
      </div>
    </div>
  )
}

function Donut({ items, total }: { items: Breakdown[]; total: number }) {
  const sum = items.reduce((s, i) => s + i.count, 0) || 1
  const C = 2 * Math.PI * 46
  let acc = 0
  const arcs = items.map((it, i) => {
    const frac = it.count / sum
    const len = Math.max(frac * C - 2, 0)
    const dash = `${len} ${C - len}`
    const offset = -(acc * C)
    acc += frac
    return { dash, offset, color: CHART[i % CHART.length], label: lbl(it.label), count: it.count, pct: (frac * 100).toFixed(1) }
  })
  return (
    <div className="flex items-center gap-4">
      <div className="relative h-28 w-28 flex-none">
        <svg viewBox="0 0 120 120" className="h-28 w-28">
          <circle cx="60" cy="60" r="46" fill="none" stroke="var(--border)" strokeWidth="15" />
          {arcs.map((a) => (
            <circle
              key={a.label}
              cx="60"
              cy="60"
              r="46"
              fill="none"
              stroke={a.color}
              strokeWidth="15"
              strokeDasharray={a.dash}
              strokeDashoffset={a.offset}
              transform="rotate(-90 60 60)"
            >
              <title>{`${a.label}: ${a.count} (${a.pct}%)`}</title>
            </circle>
          ))}
        </svg>
        <div className="absolute inset-0 grid place-items-center text-center">
          <div>
            <div className="text-xl font-bold tabular-nums">{total}</div>
            <div className="text-muted-foreground text-[10px]">Total</div>
          </div>
        </div>
      </div>
      <div className="min-w-0 flex-1 space-y-2">
        {arcs.map((a) => (
          <div key={a.label} className="flex items-center gap-2 text-sm">
            <span className="h-2.5 w-2.5 flex-none rounded-sm" style={{ background: a.color }} />
            <span className="text-muted-foreground truncate">{a.label}</span>
            <span className="ml-auto font-semibold tabular-nums">{a.count}</span>
            <span className="text-muted-foreground w-11 text-right text-xs tabular-nums">{a.pct}%</span>
          </div>
        ))}
      </div>
    </div>
  )
}

function DeptBars({ items }: { items: DeptBreakdown[] }) {
  const top = [...items].sort((a, b) => b.count - a.count).slice(0, 5)
  const max = Math.max(1, ...top.map((d) => d.count))
  return (
    <div className="space-y-2.5">
      {top.length === 0 && <p className="text-muted-foreground text-sm">—</p>}
      {top.map((d) => (
        <div key={d.department_id ?? d.department} className="space-y-1">
          <div className="flex justify-between text-xs">
            <span className="text-muted-foreground truncate">{d.department}</span>
            <span className="font-semibold tabular-nums">{d.count}</span>
          </div>
          <div className="bg-muted h-2 overflow-hidden rounded-full">
            <div className="bg-primary h-full rounded-full" style={{ width: `${(d.count / max) * 100}%` }} />
          </div>
        </div>
      ))}
    </div>
  )
}

function WorkforceKpis() {
  const { t } = useTranslation()
  const { data, isLoading } = useHeadcount()
  if (isLoading) return <p className="text-muted-foreground text-sm">{t('common.loading')}</p>
  if (!data) return null
  const statusTotal = data.by_employment_status.reduce((s, i) => s + i.count, 0)
  const deptTotal = data.by_department.reduce((s, i) => s + i.count, 0)
  return (
    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <Card>
        <KpiHeader title={t('reporting.by_employment_status')} total={statusTotal} />
        <CardContent><StackedMeter items={data.by_employment_status} /></CardContent>
      </Card>
      <Card>
        <KpiHeader title={t('reporting.by_gender')} total={data.total_active} />
        <CardContent><Donut items={data.by_gender} total={data.total_active} /></CardContent>
      </Card>
      <Card>
        <KpiHeader title={t('reporting.by_department')} total={deptTotal} />
        <CardContent><DeptBars items={data.by_department} /></CardContent>
      </Card>
      <Card>
        <KpiHeader title={t('dashboard.workforce')} />
        <CardContent className="space-y-3">
          <div>
            <div className="text-3xl font-bold tracking-tight tabular-nums">{data.total_active}</div>
            <div className="text-muted-foreground text-xs">{t('reporting.total_active')}</div>
          </div>
          <div className="flex gap-4 text-sm">
            <div>
              <div className="text-success font-semibold tabular-nums">+{data.new_hires}</div>
              <div className="text-muted-foreground text-xs">{t('reporting.new_hires')}</div>
            </div>
            <div>
              <div className="text-destructive font-semibold tabular-nums">-{data.resignations}</div>
              <div className="text-muted-foreground text-xs">{t('reporting.resignations')}</div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}

const SHORTCUTS = [
  { to: '/attendance', labelKey: 'nav.attendance', icon: Clock, primary: true },
  { to: '/leave', labelKey: 'nav.leave', icon: CalendarCheck, primary: false },
  { to: '/reimbursement', labelKey: 'nav.reimbursement', icon: Receipt, primary: false },
]

const QUICK_LINKS = [
  { to: '/self-service', labelKey: 'nav.self_service', icon: IdCard },
  { to: '/employees', labelKey: 'nav.employees', icon: Users },
  { to: '/lifecycle', labelKey: 'nav.lifecycle', icon: Shuffle },
  { to: '/payroll', labelKey: 'nav.payroll', icon: Wallet },
  { to: '/warehouse', labelKey: 'nav.warehouse_master', icon: Package },
  { to: '/reporting', labelKey: 'nav.reporting', icon: BarChart3 },
]

export function DashboardPage() {
  const { t } = useTranslation()
  const user = useAuthStore((s) => s.user)
  const canReport = useCan('report.view')
  const now = new Date()
  const { data: announcements = [] } = useAnnouncements()
  const { data: balances = [] } = useLeaveBalances(now.getFullYear())
  const { data: unread = 0 } = useUnreadCount()
  const leaveLeft = balances.reduce((s, b) => s + Number(b.available ?? 0), 0)
  const [tab, setTab] = useState<'ann' | 'con' | 'tsk'>('ann')

  return (
    <div className="space-y-5">
      {/* Attention banner */}
      {unread > 0 && (
        <Link
          to="/self-service"
          className="bg-warning-soft flex items-center gap-3 rounded-xl border border-[#F0DCA8] px-4 py-3 text-[13.5px] text-[#7A5A12]"
        >
          <TriangleAlert className="text-warning h-[18px] w-[18px] flex-none" />
          <span>{t('dashboard.alert_unread', { count: unread })}</span>
          <span className="text-primary ml-auto inline-flex items-center gap-1 font-semibold whitespace-nowrap">
            {t('dashboard.view')} <ArrowRight className="h-3.5 w-3.5" />
          </span>
        </Link>
      )}

      {/* Greeting hero */}
      <Card className="relative overflow-hidden">
        <CardContent className="pt-6">
          <h1 className="text-2xl font-bold tracking-tight">
            {t(greetingKey(now.getHours()))}, {user?.name}! {t('dashboard.greeting_suffix')}
          </h1>
          <p className="text-muted-foreground mt-1 text-sm">
            {now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}
          </p>
          <p className="text-muted-foreground mt-4 mb-2 text-xs font-semibold tracking-wider uppercase">{t('dashboard.shortcuts')}</p>
          <div className="flex flex-wrap gap-2">
            {SHORTCUTS.map((s) => {
              const Icon = s.icon
              return (
                <Link
                  key={s.to}
                  to={s.to}
                  className={
                    s.primary
                      ? 'bg-primary text-primary-foreground inline-flex h-10 items-center gap-2 rounded-lg px-4 text-sm font-medium shadow-sm'
                      : 'border-input hover:border-primary hover:bg-accent hover:text-accent-foreground inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm'
                  }
                >
                  <Icon className={s.primary ? 'h-4 w-4' : 'text-primary h-4 w-4'} />
                  {t(s.labelKey)}
                </Link>
              )
            })}
          </div>
          <svg className="text-accent pointer-events-none absolute -right-4 -bottom-6 hidden h-36 w-48 sm:block" viewBox="0 0 240 180" fill="none" aria-hidden="true">
            <circle cx="186" cy="60" r="30" fill="#FCE7A8" opacity="0.6" />
            <path d="M60 120a26 26 0 0 1 3-51.8A34 34 0 0 1 128 82a24 24 0 0 1 13 46z" fill="currentColor" />
            <path d="M150 132a20 20 0 0 1 2.4-39.9A26 26 0 0 1 203 104a18 18 0 0 1 9 35z" fill="currentColor" opacity="0.6" />
          </svg>
        </CardContent>
      </Card>

      {/* KPI row (only for users who can view reports) */}
      {canReport && <WorkforceKpis />}

      {/* Lower grid */}
      <div className="grid gap-5 lg:grid-cols-3">
        {/* Quick links */}
        <Card>
          <CardHeader className="pb-2"><CardTitle className="text-[13.5px]">{t('dashboard.quick_links')}</CardTitle></CardHeader>
          <CardContent className="grid grid-cols-2 gap-2">
            {QUICK_LINKS.map((q) => {
              const Icon = q.icon
              return (
                <Link key={q.to} to={q.to} className="hover:bg-secondary/60 flex items-center gap-2.5 rounded-lg border p-2.5 text-sm">
                  <Icon className="text-primary h-4 w-4 flex-none" />
                  <span className="truncate">{t(q.labelKey)}</span>
                </Link>
              )
            })}
          </CardContent>
        </Card>

        {/* Promo + tabbed announcements */}
        <div className="space-y-5">
          <div
            className="relative overflow-hidden rounded-xl px-5 py-5 text-white shadow-[0_10px_24px_rgba(45,130,227,0.28)]"
            style={{ background: 'linear-gradient(120deg,#2E7BDD,#4A97EE)' }}
          >
            <h3 className="text-[15.5px] font-semibold">{t('dashboard.promo_title')}</h3>
            <p className="mt-1 mb-3.5 max-w-[34ch] text-[12.5px] opacity-90">{t('dashboard.promo_body')}</p>
            <span className="text-primary inline-flex h-9 items-center gap-2 rounded-lg bg-white px-4 text-[13px] font-semibold">
              {t('dashboard.promo_cta')} <ArrowRight className="h-[15px] w-[15px]" />
            </span>
          </div>

          <Card>
            <div className="flex gap-5 border-b px-4 pt-2.5">
              {([['ann', 'dashboard.announcements'], ['con', 'dashboard.tab_contracts'], ['tsk', 'dashboard.tab_tasks']] as const).map(
                ([key, k]) => (
                  <button
                    key={key}
                    onClick={() => setTab(key)}
                    className={
                      tab === key
                        ? 'text-accent-foreground border-primary -mb-px border-b-2 py-2 text-[13.5px] font-semibold'
                        : 'text-muted-foreground -mb-px border-b-2 border-transparent py-2 text-[13.5px] font-semibold'
                    }
                  >
                    {t(k)}
                  </button>
                ),
              )}
            </div>
            <CardContent className="pt-4">
              {tab === 'ann' &&
                (announcements.length === 0 ? (
                  <p className="text-muted-foreground text-sm">{t('dashboard.no_announcements')}</p>
                ) : (
                  <div className="space-y-3">
                    {announcements.slice(0, 3).map((a) => (
                      <div key={a.id} className="border-b pb-3 last:border-0 last:pb-0">
                        <p className="text-sm font-semibold">{a.title}</p>
                        <p className="text-muted-foreground line-clamp-2 text-sm">{a.body}</p>
                      </div>
                    ))}
                  </div>
                ))}
              {tab === 'con' && <p className="text-muted-foreground text-sm">{t('dashboard.no_contracts')}</p>}
              {tab === 'tsk' && <p className="text-muted-foreground text-sm">{t('dashboard.no_tasks')}</p>}
            </CardContent>
          </Card>
        </div>

        {/* Leave balance + notifications */}
        <Card>
          <CardHeader className="pb-2"><CardTitle className="text-[13.5px]">{t('dashboard.leave_balance')}</CardTitle></CardHeader>
          <CardContent className="space-y-4">
            <div>
              <div className="text-3xl font-bold tracking-tight tabular-nums">
                {leaveLeft} <span className="text-muted-foreground text-sm font-normal">{t('dashboard.days')}</span>
              </div>
              <Link to="/leave" className="text-primary inline-flex items-center gap-1 text-sm font-medium">
                {t('nav.leave')} <ArrowRight className="h-3.5 w-3.5" />
              </Link>
            </div>
            <div className="border-t pt-3">
              <div className="text-2xl font-bold tabular-nums">{unread}</div>
              <Link to="/self-service" className="text-muted-foreground text-sm">{t('dashboard.notifications')}</Link>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
