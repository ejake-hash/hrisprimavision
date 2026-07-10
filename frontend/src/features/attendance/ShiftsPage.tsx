import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  useAssignToPeriod,
  useCreateShift,
  useDeleteShift,
  useOpenDraftPeriod,
  useRemovePeriodAssignment,
  useRoster,
  useRosterPeriod,
  useRosterPeriods,
  useShifts,
  useSubmitPeriod,
  useUpdateShift,
  type RosterPeriod,
  type RosterStatus,
  type Shift,
  type ShiftInput,
} from './shiftApi'
import { useEmployees } from '@/features/employees/api'
import { useDepartments } from '@/features/org/org-api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useCan } from '@/lib/can'

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

const STATUS_VARIANT: Record<RosterStatus, 'neutral' | 'info' | 'success' | 'destructive'> = {
  draft: 'neutral',
  submitted: 'info',
  approved: 'success',
  rejected: 'destructive',
}

function ErrorText({ msg }: { msg: string | null }) {
  if (!msg) return null
  return <p className="text-destructive text-sm">{msg}</p>
}

// ---- Shift patterns (per-department) ---------------------------------------

const emptyShift: ShiftInput = { name: '', code: '', department_id: null, start_time: '08:00', end_time: '17:00', break_minutes: 60, is_night: false }

function ShiftsSection() {
  const { t } = useTranslation()
  const { data: shifts = [] } = useShifts()
  const { data: departments = [] } = useDepartments()
  const create = useCreateShift()
  const update = useUpdateShift()
  const remove = useDeleteShift()

  const [form, setForm] = useState<ShiftInput>(emptyShift)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [error, setError] = useState<string | null>(null)

  const deptName = (id: number | null) => departments.find((d) => d.id === id)?.name ?? t('shifts.dept_none')

  const reset = () => {
    setForm(emptyShift)
    setEditingId(null)
    setError(null)
  }

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (!form.name.trim()) return
    const opts = {
      onSuccess: () => reset(),
      onError: (err: unknown) => setError(apiError(err, t('shifts.save_error'))),
    }
    if (editingId) update.mutate({ id: editingId, ...form }, opts)
    else create.mutate(form, opts)
  }

  const startEdit = (s: Shift) => {
    setEditingId(s.id)
    setError(null)
    setForm({
      name: s.name,
      code: s.code ?? '',
      department_id: s.department_id,
      start_time: s.start_time?.slice(0, 5),
      end_time: s.end_time?.slice(0, 5),
      break_minutes: s.break_minutes,
      is_night: s.is_night,
    })
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{editingId ? t('shifts.edit_shift') : t('shifts.new_shift')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <form className="flex flex-wrap items-end gap-3" onSubmit={submit}>
          <div className="space-y-1">
            <Label>{t('shifts.name')}</Label>
            <Input className="w-36" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
          </div>
          <div className="space-y-1">
            <Label>{t('shifts.department')}</Label>
            <Select
              className="sm:w-auto"
              value={form.department_id ?? ''}
              onChange={(e) => setForm({ ...form, department_id: e.target.value ? Number(e.target.value) : null })}
            >
              <option value="">{t('shifts.dept_none')}</option>
              {departments.map((d) => (
                <option key={d.id} value={d.id}>{d.name}</option>
              ))}
            </Select>
          </div>
          <div className="space-y-1">
            <Label>{t('shifts.start')}</Label>
            <Input type="time" value={form.start_time} onChange={(e) => setForm({ ...form, start_time: e.target.value })} />
          </div>
          <div className="space-y-1">
            <Label>{t('shifts.end')}</Label>
            <Input type="time" value={form.end_time} onChange={(e) => setForm({ ...form, end_time: e.target.value })} />
          </div>
          <label className="flex items-center gap-1 text-sm">
            <input type="checkbox" checked={form.is_night} onChange={(e) => setForm({ ...form, is_night: e.target.checked })} />
            {t('shifts.night')}
          </label>
          <Button type="submit" disabled={create.isPending || update.isPending}>
            {editingId ? t('common.save') : t('shifts.add')}
          </Button>
          {editingId && (
            <Button type="button" variant="outline" onClick={reset}>
              {t('common.cancel')}
            </Button>
          )}
        </form>

        <ErrorText msg={error} />

        <div className="space-y-1 text-sm">
          {shifts.length === 0 ? (
            <p className="text-muted-foreground">{t('common.empty')}</p>
          ) : (
            shifts.map((s) => (
              <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 rounded border px-3 py-1.5">
                <div className="flex items-center gap-2">
                  <span className="font-medium">{s.name}</span>
                  <Badge variant="outline">{deptName(s.department_id)}</Badge>
                </div>
                <div className="flex items-center gap-3">
                  <span className="text-muted-foreground">
                    {s.start_time?.slice(0, 5)}–{s.end_time?.slice(0, 5)} {s.is_night ? '🌙' : ''}
                  </span>
                  <Button variant="ghost" size="sm" onClick={() => startEdit(s)}>{t('common.edit')}</Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => {
                      if (confirm(t('shifts.delete_confirm'))) remove.mutate(s.id)
                    }}
                  >
                    {t('common.delete')}
                  </Button>
                </div>
              </div>
            ))
          )}
        </div>
      </CardContent>
    </Card>
  )
}

// ---- Monthly roster proposal (berjenjang approval) -------------------------

function daysInMonth(year: number, month: number) {
  return new Date(year, month, 0).getDate()
}
function pad(n: number) {
  return String(n).padStart(2, '0')
}

function PeriodEditor({ period }: { period: RosterPeriod }) {
  const { t } = useTranslation()
  const assign = useAssignToPeriod(period.id)
  const removeAssignment = useRemovePeriodAssignment(period.id)
  const submitPeriod = useSubmitPeriod(period.id)

  // Shifts usable by this department: its own + shared (null department).
  const { data: allShifts = [] } = useShifts()
  const shifts = allShifts.filter((s) => s.department_id === period.department_id || s.department_id === null)
  const { data: page } = useEmployees(null, { department_id: period.department_id })
  const employees = page?.data ?? []

  const monthStart = `${period.year}-${pad(period.month)}-01`
  const monthEnd = `${period.year}-${pad(period.month)}-${pad(daysInMonth(period.year, period.month))}`

  const [form, setForm] = useState({ shift_id: 0, employee_ids: [] as number[], from: monthStart, to: monthEnd })
  const [error, setError] = useState<string | null>(null)

  const editable = period.status === 'draft' || period.status === 'rejected'
  const toggleEmp = (id: number) =>
    setForm((f) => ({ ...f, employee_ids: f.employee_ids.includes(id) ? f.employee_ids.filter((x) => x !== id) : [...f.employee_ids, id] }))

  const doAssign = () => {
    setError(null)
    if (!form.shift_id || form.employee_ids.length === 0) return
    assign.mutate(form, {
      onSuccess: () => setForm((f) => ({ ...f, employee_ids: [] })),
      onError: (err) => setError(apiError(err, t('shifts.assign_error'))),
    })
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        <span className="font-medium">
          {period.department?.name} — {MONTHS[period.month - 1]} {period.year}
        </span>
        <Badge variant={STATUS_VARIANT[period.status]}>{t(`shifts.status_${period.status}`)}</Badge>
        <span className="text-muted-foreground text-sm">{period.assignments_count} {t('shifts.entries')}</span>
      </div>

      {period.status === 'rejected' && period.note && (
        <p className="text-destructive text-sm">{t('shifts.reject_note')}: {period.note}</p>
      )}
      {period.status === 'submitted' && <p className="text-info text-sm">{t('shifts.awaiting_approval')}</p>}
      {period.status === 'approved' && <p className="text-success text-sm">{t('shifts.approved_note')}</p>}

      {editable && (
        <div className="space-y-3 rounded-md border p-3">
          <div className="flex flex-wrap items-end gap-3">
            <div className="space-y-1">
              <Label>{t('shifts.shift')}</Label>
              <Select className="sm:w-auto" value={form.shift_id} onChange={(e) => setForm({ ...form, shift_id: Number(e.target.value) })}>
                <option value={0}>—</option>
                {shifts.map((s) => (
                  <option key={s.id} value={s.id}>{s.name} ({s.start_time?.slice(0, 5)}–{s.end_time?.slice(0, 5)})</option>
                ))}
              </Select>
            </div>
            <div className="space-y-1">
              <Label>{t('shifts.from')}</Label>
              <Input type="date" min={monthStart} max={monthEnd} value={form.from} onChange={(e) => setForm({ ...form, from: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label>{t('shifts.to')}</Label>
              <Input type="date" min={monthStart} max={monthEnd} value={form.to} onChange={(e) => setForm({ ...form, to: e.target.value })} />
            </div>
          </div>
          <div className="max-h-40 space-y-1 overflow-y-auto rounded border p-2 text-sm">
            {employees.length === 0 ? (
              <p className="text-muted-foreground">{t('shifts.no_dept_employees')}</p>
            ) : (
              employees.map((emp) => (
                <label key={emp.id} className="flex items-center gap-2">
                  <input type="checkbox" checked={form.employee_ids.includes(emp.id)} onChange={() => toggleEmp(emp.id)} />
                  {emp.full_name}
                </label>
              ))
            )}
          </div>
          <div className="flex items-center gap-3">
            <Button disabled={!form.shift_id || form.employee_ids.length === 0 || assign.isPending} onClick={doAssign}>
              {t('shifts.add_to_roster')}
            </Button>
            <ErrorText msg={error} />
          </div>
        </div>
      )}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('shifts.date')}</TableHead>
              <TableHead>{t('shifts.employee')}</TableHead>
              <TableHead>{t('shifts.shift')}</TableHead>
              {editable && <TableHead className="text-right">{t('payroll.actions')}</TableHead>}
            </TableRow>
          </TableHeader>
          <TableBody>
            {(period.assignments ?? []).length === 0 ? (
              <TableRow>
                <TableCell colSpan={editable ? 4 : 3} className="text-muted-foreground">{t('common.empty')}</TableCell>
              </TableRow>
            ) : (
              period.assignments!.map((a) => (
                <TableRow key={a.id}>
                  <TableCell className="font-medium">{a.work_date}</TableCell>
                  <TableCell>{a.employee?.full_name}</TableCell>
                  <TableCell>{a.shift?.name} ({a.shift?.start_time?.slice(0, 5)}–{a.shift?.end_time?.slice(0, 5)})</TableCell>
                  {editable && (
                    <TableCell className="text-right">
                      <Button variant="ghost" size="sm" onClick={() => removeAssignment.mutate(a.id)}>{t('common.delete')}</Button>
                    </TableCell>
                  )}
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>

      {editable && (
        <Button disabled={(period.assignments_count ?? 0) === 0 || submitPeriod.isPending} onClick={() => submitPeriod.mutate()}>
          {t('shifts.submit_period')}
        </Button>
      )}
    </div>
  )
}

const CURRENT_YEAR = new Date().getFullYear()
const CURRENT_MONTH = new Date().getMonth() + 1
const YEAR_OPTIONS = [CURRENT_YEAR - 1, CURRENT_YEAR, CURRENT_YEAR + 1]

function RosterProposalSection() {
  const { t } = useTranslation()
  const { data: departments = [] } = useDepartments()

  const [deptId, setDeptId] = useState(0)
  const [year, setYear] = useState(CURRENT_YEAR)
  const [month, setMonth] = useState(CURRENT_MONTH)
  const [openedId, setOpenedId] = useState<number | null>(null)
  const [error, setError] = useState<string | null>(null)

  const open = useOpenDraftPeriod()
  const { data: period } = useRosterPeriod(openedId)
  const { data: periods = [] } = useRosterPeriods()

  const doOpen = () => {
    setError(null)
    if (!deptId) return
    open.mutate(
      { department_id: deptId, year, month },
      { onSuccess: (p) => setOpenedId(p.id), onError: (err) => setError(apiError(err, t('shifts.open_error'))) },
    )
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('shifts.proposal_title')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="flex flex-wrap items-end gap-3">
          <div className="space-y-1">
            <Label>{t('shifts.department')}</Label>
            <Select className="sm:w-auto" value={deptId} onChange={(e) => setDeptId(Number(e.target.value))}>
              <option value={0}>—</option>
              {departments.map((d) => (
                <option key={d.id} value={d.id}>{d.name}</option>
              ))}
            </Select>
          </div>
          <div className="space-y-1">
            <Label>{t('shifts.month')}</Label>
            <Select className="sm:w-auto" value={month} onChange={(e) => setMonth(Number(e.target.value))}>
              {MONTHS.map((m, i) => (
                <option key={m} value={i + 1}>{m}</option>
              ))}
            </Select>
          </div>
          <div className="space-y-1">
            <Label>{t('shifts.year')}</Label>
            <Select className="sm:w-auto" value={year} onChange={(e) => setYear(Number(e.target.value))}>
              {YEAR_OPTIONS.map((y) => (
                <option key={y} value={y}>{y}</option>
              ))}
            </Select>
          </div>
          <Button disabled={!deptId || open.isPending} onClick={doOpen}>
            {t('shifts.open_draft')}
          </Button>
        </div>

        <ErrorText msg={error} />

        {period && openedId != null && <PeriodEditor period={period} />}

        {periods.length > 0 && (
          <div className="space-y-2">
            <p className="text-muted-foreground text-xs font-medium uppercase tracking-wide">{t('shifts.recent_periods')}</p>
            <div className="rounded-md border overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>{t('shifts.department')}</TableHead>
                    <TableHead>{t('shifts.period')}</TableHead>
                    <TableHead>{t('shifts.status')}</TableHead>
                    <TableHead className="text-right">{t('shifts.entries')}</TableHead>
                    <TableHead className="text-right">{t('payroll.actions')}</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {periods.map((p) => (
                    <TableRow key={p.id}>
                      <TableCell className="font-medium">{p.department?.name}</TableCell>
                      <TableCell>{MONTHS[p.month - 1]} {p.year}</TableCell>
                      <TableCell><Badge variant={STATUS_VARIANT[p.status]}>{t(`shifts.status_${p.status}`)}</Badge></TableCell>
                      <TableCell className="text-right">{p.assignments_count}</TableCell>
                      <TableCell className="text-right">
                        <Button variant="ghost" size="sm" onClick={() => setOpenedId(p.id)}>{t('shifts.open')}</Button>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  )
}

// ---- Effective roster (approved + direct) ----------------------------------

function RosterViewSection() {
  const { t } = useTranslation()
  const [range, setRange] = useState({ from: '', to: '' })
  const roster = useRoster(range.from, range.to, !!(range.from && range.to))

  return (
    <Card>
      <CardHeader className="flex flex-col gap-3 space-y-0 sm:flex-row sm:items-center sm:justify-between">
        <CardTitle className="text-base">{t('shifts.roster')}</CardTitle>
        <div className="flex flex-wrap items-end gap-2">
          <Input type="date" className="w-40" value={range.from} onChange={(e) => setRange({ ...range, from: e.target.value })} />
          <Input type="date" className="w-40" value={range.to} onChange={(e) => setRange({ ...range, to: e.target.value })} />
        </div>
      </CardHeader>
      <CardContent className="overflow-x-auto">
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
  )
}

export function ShiftsPage() {
  const { t } = useTranslation()
  const canCorrect = useCan('attendance.correct')
  const canManageRoster = useCan('roster.propose')
  const canViewAnyRoster = useCan('roster.view_any')

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('shifts.title')}</h1>
      {canCorrect && <ShiftsSection />}
      {(canManageRoster || canViewAnyRoster) && <RosterProposalSection />}
      <RosterViewSection />
    </div>
  )
}
