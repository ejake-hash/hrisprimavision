import { useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useEmployees } from '@/features/employees/api'
import {
  useChecklist,
  useMovements,
  useRecordMovement,
  useStartChecklist,
  useToggleChecklistItem,
} from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Badge } from '@/components/ui/badge'

const rupiah = (v: string | number | null) => (v == null ? '—' : 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v))))
const EVENT_TYPES = ['promotion', 'mutation', 'transfer', 'salary_adjustment']

export function LifecyclePage() {
  const { t } = useTranslation()
  const { data: page } = useEmployees(null)
  const employees = page?.data ?? []
  const [employeeId, setEmployeeId] = useState<number | null>(null)

  const departments = useMemo(() => {
    const map = new Map<number, string>()
    employees.forEach((e) => e.department && map.set(e.department.id, e.department.name))
    return [...map].map(([id, name]) => ({ id, name }))
  }, [employees])
  const positions = useMemo(() => {
    const map = new Map<number, string>()
    employees.forEach((e) => e.position && map.set(e.position.id, e.position.title))
    return [...map].map(([id, title]) => ({ id, title }))
  }, [employees])

  const { data: movements = [] } = useMovements(employeeId)
  const record = useRecordMovement(employeeId)
  const { data: checklist = [] } = useChecklist(employeeId)
  const startChecklist = useStartChecklist(employeeId)
  const toggleItem = useToggleChecklistItem(employeeId)

  const [form, setForm] = useState({ effective_date: '', event_type: 'promotion', to_position_id: 0, to_department_id: 0, to_base_salary: 0, note: '' })

  const onRecord = (e: React.FormEvent) => {
    e.preventDefault()
    if (!employeeId || !form.effective_date) return
    record.mutate(
      {
        effective_date: form.effective_date,
        event_type: form.event_type,
        to_position_id: form.to_position_id || null,
        to_department_id: form.to_department_id || null,
        to_base_salary: form.to_base_salary || null,
        note: form.note || undefined,
      },
      { onSuccess: () => setForm({ ...form, to_base_salary: 0, note: '' }) },
    )
  }

  const byType = (type: 'onboarding' | 'offboarding') => checklist.filter((c) => c.type === type)

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('lifecycle.title')}</h1>

      <div className="max-w-sm space-y-1">
        <Label htmlFor="emp">{t('lifecycle.employee')}</Label>
        <Select
          id="emp"
          className="w-full"
          value={employeeId ?? 0}
          onChange={(e) => setEmployeeId(Number(e.target.value) || null)}
        >
          <option value={0}>—</option>
          {employees.map((e) => (
            <option key={e.id} value={e.id}>
              {e.full_name} ({e.employee_number})
            </option>
          ))}
        </Select>
      </div>

      {employeeId && (
        <>
          <Card>
            <CardHeader>
              <CardTitle className="text-base">{t('lifecycle.new_movement')}</CardTitle>
            </CardHeader>
            <CardContent>
              <form className="flex flex-wrap items-end gap-3" onSubmit={onRecord}>
                <div className="space-y-1">
                  <Label>{t('lifecycle.event_type')}</Label>
                  <Select
                    className="sm:w-auto"
                    value={form.event_type}
                    onChange={(e) => setForm({ ...form, event_type: e.target.value })}
                  >
                    {EVENT_TYPES.map((ev) => (
                      <option key={ev} value={ev}>
                        {t(`lifecycle.event.${ev}`)}
                      </option>
                    ))}
                  </Select>
                </div>
                <div className="space-y-1">
                  <Label>{t('lifecycle.effective_date')}</Label>
                  <Input type="date" value={form.effective_date} onChange={(e) => setForm({ ...form, effective_date: e.target.value })} />
                </div>
                <div className="space-y-1">
                  <Label>{t('lifecycle.to_position')}</Label>
                  <Select className="sm:w-auto" value={form.to_position_id} onChange={(e) => setForm({ ...form, to_position_id: Number(e.target.value) })}>
                    <option value={0}>—</option>
                    {positions.map((p) => (
                      <option key={p.id} value={p.id}>{p.title}</option>
                    ))}
                  </Select>
                </div>
                <div className="space-y-1">
                  <Label>{t('lifecycle.to_department')}</Label>
                  <Select className="sm:w-auto" value={form.to_department_id} onChange={(e) => setForm({ ...form, to_department_id: Number(e.target.value) })}>
                    <option value={0}>—</option>
                    {departments.map((d) => (
                      <option key={d.id} value={d.id}>{d.name}</option>
                    ))}
                  </Select>
                </div>
                <div className="space-y-1">
                  <Label>{t('lifecycle.to_salary')}</Label>
                  <Input type="number" className="w-full sm:w-40" value={form.to_base_salary || ''} onChange={(e) => setForm({ ...form, to_base_salary: Number(e.target.value) })} />
                </div>
                <div className="space-y-1">
                  <Label>{t('lifecycle.note')}</Label>
                  <Input className="w-full sm:w-56" value={form.note} onChange={(e) => setForm({ ...form, note: e.target.value })} />
                </div>
                <Button type="submit" disabled={record.isPending}>
                  {t('lifecycle.record')}
                </Button>
                {record.isError && <span className="text-destructive text-sm">{t('lifecycle.error')}</span>}
              </form>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="text-base">{t('lifecycle.history')}</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="overflow-x-auto">
                <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>{t('lifecycle.effective_date')}</TableHead>
                    <TableHead>{t('lifecycle.event_type')}</TableHead>
                    <TableHead className="text-right">{t('lifecycle.from_salary')}</TableHead>
                    <TableHead className="text-right">{t('lifecycle.to_salary')}</TableHead>
                    <TableHead>{t('lifecycle.applied')}</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {movements.length === 0 ? (
                    <TableRow>
                      <TableCell colSpan={5} className="text-muted-foreground">
                        {t('common.empty')}
                      </TableCell>
                    </TableRow>
                  ) : (
                    movements.map((m) => (
                      <TableRow key={m.id}>
                        <TableCell className="font-medium">{m.effective_date}</TableCell>
                        <TableCell>{t(`lifecycle.event.${m.event_type}`, m.event_type)}</TableCell>
                        <TableCell className="text-right">{rupiah(m.from_salary)}</TableCell>
                        <TableCell className="text-right">{rupiah(m.to_salary)}</TableCell>
                        <TableCell>
                          {m.applied_at ? (
                            <Badge variant="success">{t('lifecycle.applied')}</Badge>
                          ) : (
                            <Badge variant="warning">{t('lifecycle.scheduled')}</Badge>
                          )}
                        </TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
                </Table>
              </div>
            </CardContent>
          </Card>

          <div className="grid gap-4 lg:grid-cols-2">
            {(['onboarding', 'offboarding'] as const).map((type) => {
              const items = byType(type)
              return (
                <Card key={type}>
                  <CardHeader className="flex flex-col gap-3 space-y-0 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle className="text-base">{t(`lifecycle.${type}`)}</CardTitle>
                    {items.length === 0 && (
                      <Button size="sm" variant="outline" disabled={startChecklist.isPending} onClick={() => startChecklist.mutate(type)}>
                        {t('lifecycle.start')}
                      </Button>
                    )}
                  </CardHeader>
                  <CardContent className="space-y-2">
                    {items.length === 0 ? (
                      <p className="text-muted-foreground text-sm">{t('lifecycle.not_started')}</p>
                    ) : (
                      items.map((item) => (
                        <label key={item.id} className="flex items-center gap-2 text-sm">
                          <input
                            type="checkbox"
                            checked={item.is_done}
                            onChange={(e) => toggleItem.mutate({ id: item.id, is_done: e.target.checked })}
                          />
                          <span className={item.is_done ? 'text-muted-foreground line-through' : ''}>{item.title}</span>
                        </label>
                      ))
                    )}
                  </CardContent>
                </Card>
              )
            })}
          </div>
        </>
      )}
    </div>
  )
}
