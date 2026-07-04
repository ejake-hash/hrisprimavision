import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useCreateCycle, useCreateGoal, useCycles, useGoals, useReviews, useUpdateGoal } from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { useCan } from '@/lib/can'
import { Badge } from '@/components/ui/badge'

export function PerformancePage() {
  const { t } = useTranslation()
  const { data: cycles = [] } = useCycles()
  const { data: goals = [] } = useGoals()
  const { data: reviews = [] } = useReviews()
  const createCycle = useCreateCycle()
  const createGoal = useCreateGoal()
  const updateGoal = useUpdateGoal()
  const canManage = useCan('performance.manage')
  const canReview = useCan('performance.review') || canManage

  const [cycleName, setCycleName] = useState('')
  const [goal, setGoal] = useState({ title: '', type: 'okr', cycle_id: 0 })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('performance.title')}</h1>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('performance.cycles')}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {canManage && (
              <form
                className="flex items-end gap-2"
                onSubmit={(e) => {
                  e.preventDefault()
                  if (!cycleName.trim()) return
                  createCycle.mutate({ name: cycleName, type: 'annual' }, { onSuccess: () => setCycleName('') })
                }}
              >
                <div className="flex-1 space-y-1">
                  <Label>{t('performance.new_cycle')}</Label>
                  <Input value={cycleName} onChange={(e) => setCycleName(e.target.value)} />
                </div>
                <Button type="submit" disabled={createCycle.isPending}>
                  {t('performance.add')}
                </Button>
              </form>
            )}
            <div className="space-y-1 text-sm">
              {cycles.length === 0 && <p className="text-muted-foreground">{t('common.empty')}</p>}
              {cycles.map((c) => (
                <div key={c.id} className="flex items-center justify-between rounded border px-3 py-2">
                  <span>{c.name}</span>
                  <span className="text-muted-foreground text-xs">
                    {c.type} · {c.status} · {c.goals_count ?? 0} goal
                  </span>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('performance.goals')}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            <form
              className="flex flex-wrap items-end gap-2"
              onSubmit={(e) => {
                e.preventDefault()
                if (!goal.title.trim()) return
                createGoal.mutate({ title: goal.title, type: goal.type, cycle_id: goal.cycle_id || null }, { onSuccess: () => setGoal({ ...goal, title: '' }) })
              }}
            >
              <div className="flex-1 space-y-1">
                <Label>{t('performance.new_goal')}</Label>
                <Input value={goal.title} onChange={(e) => setGoal({ ...goal, title: e.target.value })} />
              </div>
              <div className="space-y-1">
                <Label>{t('performance.type')}</Label>
                <Select className="sm:w-auto" value={goal.type} onChange={(e) => setGoal({ ...goal, type: e.target.value })}>
                  <option value="okr">OKR</option>
                  <option value="kpi">KPI</option>
                </Select>
              </div>
              <div className="space-y-1">
                <Label>{t('performance.cycle')}</Label>
                <Select className="sm:w-auto" value={goal.cycle_id} onChange={(e) => setGoal({ ...goal, cycle_id: Number(e.target.value) })}>
                  <option value={0}>—</option>
                  {cycles.map((c) => (
                    <option key={c.id} value={c.id}>{c.name}</option>
                  ))}
                </Select>
              </div>
              <Button type="submit" disabled={createGoal.isPending}>
                {t('performance.add')}
              </Button>
            </form>

            <div className="space-y-3">
              {goals.length === 0 && <p className="text-muted-foreground text-sm">{t('common.empty')}</p>}
              {goals.map((g) => (
                <div key={g.id} className="space-y-1">
                  <div className="flex items-center justify-between text-sm">
                    <span className="font-medium">
                      <span className="text-muted-foreground mr-1 text-xs uppercase">{g.type}</span>
                      {g.title}
                    </span>
                    <span className="text-muted-foreground">{Math.round(Number(g.progress))}%</span>
                  </div>
                  <input
                    type="range"
                    min={0}
                    max={100}
                    defaultValue={Math.round(Number(g.progress))}
                    className="w-full"
                    onMouseUp={(e) => updateGoal.mutate({ id: g.id, progress: Number((e.target as HTMLInputElement).value) })}
                    onTouchEnd={(e) => updateGoal.mutate({ id: g.id, progress: Number((e.target as HTMLInputElement).value) })}
                  />
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">{canReview ? t('performance.reviews') : t('performance.my_reviews')}</CardTitle>
        </CardHeader>
        <CardContent className="space-y-2">
          {reviews.length === 0 ? (
            <p className="text-muted-foreground text-sm">{t('common.empty')}</p>
          ) : (
            reviews.map((r) => (
              <div key={r.id} className="flex items-center justify-between rounded border px-3 py-2 text-sm">
                <span>
                  {r.employee?.full_name ?? `#${r.employee_id}`} · {r.cycle?.name}
                </span>
                <span className="flex items-center gap-2">
                  {r.rating && <span className="font-semibold">★ {r.rating}</span>}
                  {r.box9 && <span className="text-muted-foreground text-xs">{r.box9}</span>}
                  <Badge variant={r.status === 'submitted' ? 'info' : 'warning'}>{r.status}</Badge>
                </span>
              </div>
            ))
          )}
        </CardContent>
      </Card>
    </div>
  )
}
