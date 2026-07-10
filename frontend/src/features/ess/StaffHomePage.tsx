import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { useAuthStore } from '@/stores/auth'
import { useClock, useAttendanceRecords } from '@/features/attendance/api'
import { useLeaveBalances } from '@/features/leave/api'
import { useAnnouncements } from '@/features/engagement/api'
import { useUnreadCount } from '@/features/ess/api'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'

const pad = (n: number) => String(n).padStart(2, '0')
const timeOf = (iso: string | null) => (iso ? new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '—')

const QUICK_ACTIONS: { to: string; emoji: string; key: string }[] = [
  { to: '/my-payslips', emoji: '💰', key: 'staff.payslip' },
  { to: '/leave', emoji: '🏖️', key: 'staff.leave' },
  { to: '/attendance', emoji: '⏱️', key: 'staff.overtime' },
  { to: '/reimbursement', emoji: '🧾', key: 'staff.reimburse' },
  { to: '/self-service', emoji: '👤', key: 'staff.profile' },
  { to: '/performance', emoji: '🎯', key: 'staff.performance' },
  { to: '/learning', emoji: '🎓', key: 'staff.learning' },
  { to: '/engagement', emoji: '📢', key: 'staff.engagement' },
  { to: '/directory', emoji: '📇', key: 'staff.directory' },
]

export function StaffHomePage() {
  const { t } = useTranslation()
  const user = useAuthStore((s) => s.user)
  const now = new Date()
  const month = `${now.getFullYear()}-${pad(now.getMonth() + 1)}`
  const todayStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`

  const { data: records = [] } = useAttendanceRecords(month)
  const clock = useClock()
  const { data: balances = [] } = useLeaveBalances(now.getFullYear())
  const { data: announcements = [] } = useAnnouncements()
  const { data: unread = 0 } = useUnreadCount()

  const [workMode, setWorkMode] = useState<'office' | 'wfh' | 'remote'>('office')
  const today = records.find((r) => r.work_date === todayStr)
  const clockedIn = !!today?.clock_in
  const clockedOut = !!today?.clock_out
  const leaveLeft = balances.reduce((sum, b) => sum + Number(b.available ?? 0), 0)
  const latest = announcements[0]

  const greeting = now.getHours() < 11 ? t('staff.morning') : now.getHours() < 15 ? t('staff.afternoon') : now.getHours() < 18 ? t('staff.evening') : t('staff.night')

  return (
    <div className="mx-auto max-w-md space-y-6 pb-8">
      <div>
        <p className="text-muted-foreground text-sm">{greeting},</p>
        <h1 className="text-2xl font-bold tracking-tight">{user?.name}</h1>
        <p className="text-muted-foreground text-xs">
          {now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}
        </p>
      </div>

      {/* Clock in/out hero */}
      <Card className="overflow-hidden">
        <CardContent className="space-y-3 pt-6">
          <div className="flex items-center justify-between text-sm">
            <div>
              <p className="text-muted-foreground text-xs">{t('staff.clock_in')}</p>
              <p className="text-lg font-semibold">{timeOf(today?.clock_in ?? null)}</p>
            </div>
            <div className="text-right">
              <p className="text-muted-foreground text-xs">{t('staff.clock_out')}</p>
              <p className="text-lg font-semibold">{timeOf(today?.clock_out ?? null)}</p>
            </div>
          </div>

          {!clockedIn && (
            <>
              <div className="flex gap-1 rounded-lg bg-muted p-1 text-sm">
                {(['office', 'wfh', 'remote'] as const).map((m) => (
                  <button
                    key={m}
                    type="button"
                    onClick={() => setWorkMode(m)}
                    className={`flex-1 rounded-md py-1.5 ${workMode === m ? 'bg-background font-medium shadow-sm' : 'text-muted-foreground'}`}
                  >
                    {t(`staff.mode_${m}`)}
                  </button>
                ))}
              </div>
              <Button className="h-12 w-full text-base" disabled={clock.isPending} onClick={() => clock.mutate({ action: 'clock-in', workMode })}>
                ⏰ {t('staff.do_clock_in')}
              </Button>
            </>
          )}
          {clockedIn && !clockedOut && (
            <Button variant="outline" className="h-12 w-full text-base" disabled={clock.isPending} onClick={() => clock.mutate('clock-out')}>
              🏁 {t('staff.do_clock_out')}
            </Button>
          )}
          {clockedIn && clockedOut && (
            <div className="rounded-md bg-green-50 py-2 text-center text-sm font-medium text-green-700">
              ✅ {t('staff.attendance_done')}
            </div>
          )}
          {today && today.late_minutes > 0 && (
            <p className="text-center text-xs text-amber-600">{t('staff.late', { minutes: today.late_minutes })}</p>
          )}
          {clock.isError && <p className="text-destructive text-center text-xs">{t('staff.clock_error')}</p>}
        </CardContent>
      </Card>

      {/* Summary chips */}
      <div className="grid grid-cols-2 gap-3">
        <Card>
          <CardContent className="pt-6">
            <p className="text-muted-foreground text-xs">{t('staff.leave_left')}</p>
            <p className="text-2xl font-bold">
              {leaveLeft} <span className="text-muted-foreground text-sm font-normal">{t('staff.days')}</span>
            </p>
          </CardContent>
        </Card>
        <Link to="/self-service" className="block">
          <Card className="h-full">
            <CardContent className="pt-6">
              <p className="text-muted-foreground text-xs">{t('staff.notifications')}</p>
              <p className="text-2xl font-bold">
                {unread} <span className="text-muted-foreground text-sm font-normal">{t('staff.new')}</span>
              </p>
            </CardContent>
          </Card>
        </Link>
      </div>

      {/* Quick actions */}
      <div>
        <h2 className="mb-2 text-sm font-semibold">{t('staff.quick_actions')}</h2>
        <div className="grid grid-cols-4 gap-2">
          {QUICK_ACTIONS.map((a) => (
            <Link
              key={a.key}
              to={a.to}
              className="hover:bg-muted flex flex-col items-center gap-1 rounded-lg border p-3 text-center"
            >
              <span className="text-2xl">{a.emoji}</span>
              <span className="text-[11px] leading-tight">{t(a.key)}</span>
            </Link>
          ))}
        </div>
      </div>

      {/* Latest announcement */}
      {latest && (
        <div>
          <h2 className="mb-2 text-sm font-semibold">{t('staff.announcement')}</h2>
          <Link to="/engagement">
            <Card>
              <CardContent className="pt-6">
                <p className="font-medium">{latest.title}</p>
                <p className="text-muted-foreground line-clamp-2 text-sm">{latest.body}</p>
              </CardContent>
            </Card>
          </Link>
        </div>
      )}
    </div>
  )
}
