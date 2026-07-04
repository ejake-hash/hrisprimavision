import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useAssignRoster, useCreateShift, useRoster, useShifts } from './shiftApi'
import { useEmployees } from '@/features/employees/api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useCan } from '@/lib/can'

export function ShiftsPage() {
  const { t } = useTranslation()
  const { data: shifts = [] } = useShifts()
  const { data: page } = useEmployees(null)
  const employees = page?.data ?? []
  const createShift = useCreateShift()
  const assign = useAssignRoster()
  const canManage = useCan('attendance.correct')

  const [shift, setShift] = useState({ name: '', code: '', start_time: '08:00', end_time: '17:00', break_minutes: 60, is_night: false })
  const [assignForm, setAssignForm] = useState({ shift_id: 0, employee_ids: [] as number[], from: '', to: '' })
  const [range, setRange] = useState({ from: '', to: '' })
  const roster = useRoster(range.from, range.to, !!(range.from && range.to))

  const toggleEmp = (id: number) =>
    setAssignForm((f) => ({ ...f, employee_ids: f.employee_ids.includes(id) ? f.employee_ids.filter((x) => x !== id) : [...f.employee_ids, id] }))

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('shifts.title')}</h1>

      {canManage && (
        <div className="grid gap-4 lg:grid-cols-2">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">{t('shifts.new_shift')}</CardTitle>
            </CardHeader>
            <CardContent>
              <form
                className="flex flex-wrap items-end gap-3"
                onSubmit={(e) => {
                  e.preventDefault()
                  if (!shift.name.trim()) return
                  createShift.mutate(shift, { onSuccess: () => setShift({ ...shift, name: '', code: '' }) })
                }}
              >
                <div className="space-y-1">
                  <Label>{t('shifts.name')}</Label>
                  <Input className="w-36" value={shift.name} onChange={(e) => setShift({ ...shift, name: e.target.value })} />
                </div>
                <div className="space-y-1">
                  <Label>{t('shifts.start')}</Label>
                  <Input type="time" value={shift.start_time} onChange={(e) => setShift({ ...shift, start_time: e.target.value })} />
                </div>
                <div className="space-y-1">
                  <Label>{t('shifts.end')}</Label>
                  <Input type="time" value={shift.end_time} onChange={(e) => setShift({ ...shift, end_time: e.target.value })} />
                </div>
                <label className="flex items-center gap-1 text-sm">
                  <input type="checkbox" checked={shift.is_night} onChange={(e) => setShift({ ...shift, is_night: e.target.checked })} />
                  {t('shifts.night')}
                </label>
                <Button type="submit" disabled={createShift.isPending}>
                  {t('shifts.add')}
                </Button>
              </form>
              <div className="mt-3 space-y-1 text-sm">
                {shifts.map((s) => (
                  <div key={s.id} className="flex justify-between rounded border px-3 py-1.5">
                    <span className="font-medium">{s.name}</span>
                    <span className="text-muted-foreground">
                      {s.start_time?.slice(0, 5)}–{s.end_time?.slice(0, 5)} {s.is_night ? '🌙' : ''}
                    </span>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="text-base">{t('shifts.assign')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              <div className="flex flex-wrap items-end gap-3">
                <div className="space-y-1">
                  <Label>{t('shifts.shift')}</Label>
                  <Select className="sm:w-auto" value={assignForm.shift_id} onChange={(e) => setAssignForm({ ...assignForm, shift_id: Number(e.target.value) })}>
                    <option value={0}>—</option>
                    {shifts.map((s) => (
                      <option key={s.id} value={s.id}>{s.name}</option>
                    ))}
                  </Select>
                </div>
                <div className="space-y-1">
                  <Label>{t('shifts.from')}</Label>
                  <Input type="date" value={assignForm.from} onChange={(e) => setAssignForm({ ...assignForm, from: e.target.value })} />
                </div>
                <div className="space-y-1">
                  <Label>{t('shifts.to')}</Label>
                  <Input type="date" value={assignForm.to} onChange={(e) => setAssignForm({ ...assignForm, to: e.target.value })} />
                </div>
              </div>
              <div className="max-h-40 space-y-1 overflow-y-auto rounded border p-2 text-sm">
                {employees.map((emp) => (
                  <label key={emp.id} className="flex items-center gap-2">
                    <input type="checkbox" checked={assignForm.employee_ids.includes(emp.id)} onChange={() => toggleEmp(emp.id)} />
                    {emp.full_name}
                  </label>
                ))}
              </div>
              <Button
                disabled={!assignForm.shift_id || assignForm.employee_ids.length === 0 || !assignForm.from || !assignForm.to || assign.isPending}
                onClick={() => assign.mutate(assignForm)}
              >
                {t('shifts.assign_btn')}
              </Button>
            </CardContent>
          </Card>
        </div>
      )}

      <Card>
        <CardHeader className="flex-row items-center justify-between space-y-0">
          <CardTitle className="text-base">{t('shifts.roster')}</CardTitle>
          <div className="flex items-end gap-2">
            <Input type="date" className="w-40" value={range.from} onChange={(e) => setRange({ ...range, from: e.target.value })} />
            <Input type="date" className="w-40" value={range.to} onChange={(e) => setRange({ ...range, to: e.target.value })} />
          </div>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('shifts.date')}</TableHead>
                <TableHead>{t('shifts.employee')}</TableHead>
                <TableHead>{t('shifts.shift')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {(roster.data ?? []).length === 0 ? (
                <TableRow>
                  <TableCell colSpan={3} className="text-muted-foreground">
                    {range.from && range.to ? t('common.empty') : t('shifts.pick_range')}
                  </TableCell>
                </TableRow>
              ) : (
                roster.data!.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell className="font-medium">{r.work_date}</TableCell>
                    <TableCell>{r.employee?.full_name}</TableCell>
                    <TableCell>
                      {r.shift?.name} ({r.shift?.start_time?.slice(0, 5)}–{r.shift?.end_time?.slice(0, 5)})
                    </TableCell>
                  </TableRow>
                ))
              )}
            </TableBody>
          </Table>
        </CardContent>
      </Card>
    </div>
  )
}
