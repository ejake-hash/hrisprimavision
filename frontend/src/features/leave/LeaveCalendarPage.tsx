import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

type CalendarEntry = {
  id: number
  employee: { id: number; full_name: string; employee_number: string }
  leave_type: string | null
  paid: boolean
  start_date: string
  end_date: string
  days: string
}
type CalendarResponse = { data: CalendarEntry[]; conflicts: Record<string, number> }

const firstOfMonth = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`
}
const lastOfMonth = () => {
  const d = new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export function LeaveCalendarPage() {
  const { t } = useTranslation()
  const [range, setRange] = useState({ from: firstOfMonth(), to: lastOfMonth() })
  const { data } = useQuery({
    queryKey: ['leave-calendar', range.from, range.to],
    queryFn: async () => (await api.get<CalendarResponse>('/leave/calendar', { params: range })).data,
  })

  const entries = data?.data ?? []
  const conflicts = data?.conflicts ?? {}
  const conflictDates = Object.keys(conflicts)

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-2xl font-bold tracking-tight">{t('leavecal.title')}</h1>
        <div className="flex flex-wrap items-end gap-2">
          <Input type="date" className="w-40" value={range.from} onChange={(e) => setRange({ ...range, from: e.target.value })} />
          <Input type="date" className="w-40" value={range.to} onChange={(e) => setRange({ ...range, to: e.target.value })} />
        </div>
      </div>

      {conflictDates.length > 0 && (
        <Card className="border-amber-300">
          <CardHeader className="pb-2">
            <CardTitle className="text-base text-amber-700">⚠️ {t('leavecal.conflicts')}</CardTitle>
          </CardHeader>
          <CardContent className="flex flex-wrap gap-2 text-sm">
            {conflictDates.map((d) => (
              <span key={d} className="rounded bg-amber-100 px-2 py-0.5 text-amber-800">
                {d} — {conflicts[d]} {t('leavecal.people')}
              </span>
            ))}
          </CardContent>
        </Card>
      )}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('leavecal.employee')}</TableHead>
              <TableHead>{t('leavecal.type')}</TableHead>
              <TableHead>{t('leavecal.period')}</TableHead>
              <TableHead className="text-right">{t('leavecal.days')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {entries.length === 0 ? (
              <TableRow>
                <TableCell colSpan={4} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              entries.map((e) => (
                <TableRow key={e.id}>
                  <TableCell className="font-medium">{e.employee.full_name}</TableCell>
                  <TableCell>
                    {e.leave_type} {!e.paid && <span className="text-muted-foreground text-xs">({t('leavecal.unpaid')})</span>}
                  </TableCell>
                  <TableCell>
                    {e.start_date} → {e.end_date}
                  </TableCell>
                  <TableCell className="text-right">{e.days}</TableCell>
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>
    </div>
  )
}
