import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  useAssignSalary,
  useCreateSalaryComponent,
  useDeleteAssignment,
  useDeleteSalaryComponent,
  useEmployeeSalary,
  useSalaryComponents,
} from './config-api'
import { useEmployees } from '@/features/employees/api'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'

const rupiah = (v: string | number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v)))

function ComponentsSection() {
  const { t } = useTranslation()
  const { data: components = [] } = useSalaryComponents()
  const createComponent = useCreateSalaryComponent()
  const deleteComponent = useDeleteSalaryComponent()

  const [form, setForm] = useState({
    code: '',
    name: '',
    type: 'earning' as 'earning' | 'deduction',
    taxable: true,
    is_bpjs_base: true,
  })

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('salary.components_title')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <form
          className="flex flex-wrap items-end gap-3"
          onSubmit={(e) => {
            e.preventDefault()
            createComponent.mutate(form, { onSuccess: () => setForm({ ...form, code: '', name: '' }) })
          }}
        >
          <div className="space-y-1">
            <Label htmlFor="code">{t('salary.code')}</Label>
            <Input id="code" className="w-32" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} required />
          </div>
          <div className="space-y-1">
            <Label htmlFor="name">{t('salary.name')}</Label>
            <Input id="name" className="w-48" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
          </div>
          <div className="space-y-1">
            <Label htmlFor="type">{t('salary.type')}</Label>
            <Select
              id="type"
              className="sm:w-auto"
              value={form.type}
              onChange={(e) => setForm({ ...form, type: e.target.value as 'earning' | 'deduction' })}
            >
              <option value="earning">{t('salary.earning')}</option>
              <option value="deduction">{t('salary.deduction')}</option>
            </Select>
          </div>
          <label className="flex items-center gap-1.5 text-sm">
            <input type="checkbox" checked={form.taxable} onChange={(e) => setForm({ ...form, taxable: e.target.checked })} />
            {t('salary.taxable')}
          </label>
          <label className="flex items-center gap-1.5 text-sm">
            <input type="checkbox" checked={form.is_bpjs_base} onChange={(e) => setForm({ ...form, is_bpjs_base: e.target.checked })} />
            {t('salary.bpjs_base')}
          </label>
          <Button type="submit" disabled={createComponent.isPending}>
            {t('salary.add')}
          </Button>
        </form>

        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('salary.code')}</TableHead>
                <TableHead>{t('salary.name')}</TableHead>
                <TableHead>{t('salary.type')}</TableHead>
                <TableHead>{t('salary.taxable')}</TableHead>
                <TableHead>BPJS</TableHead>
                <TableHead className="text-right">{t('payroll.actions')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {components.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={6} className="text-muted-foreground">
                    {t('common.empty')}
                  </TableCell>
                </TableRow>
              ) : (
                components.map((c) => (
                  <TableRow key={c.id}>
                    <TableCell className="font-medium">{c.code}</TableCell>
                    <TableCell>{c.name}</TableCell>
                    <TableCell>{c.type === 'earning' ? t('salary.earning') : t('salary.deduction')}</TableCell>
                    <TableCell>{c.taxable ? '✓' : '—'}</TableCell>
                    <TableCell>{c.is_bpjs_base ? '✓' : '—'}</TableCell>
                    <TableCell className="text-right">
                      <Button variant="ghost" size="sm" onClick={() => deleteComponent.mutate(c.id)}>
                        {t('salary.delete')}
                      </Button>
                    </TableCell>
                  </TableRow>
                ))
              )}
            </TableBody>
          </Table>
        </div>
      </CardContent>
    </Card>
  )
}

function EmployeeSalarySection() {
  const { t } = useTranslation()
  const { data: employeesPage } = useEmployees(null)
  const { data: components = [] } = useSalaryComponents()
  const employees = employeesPage?.data ?? []

  const [employeeId, setEmployeeId] = useState<number | null>(null)
  const { data: assignments = [] } = useEmployeeSalary(employeeId)
  const assign = useAssignSalary(employeeId ?? 0)
  const remove = useDeleteAssignment(employeeId ?? 0)

  const [form, setForm] = useState({ salary_component_id: 0, amount: 0, effective_date: '2026-01-01' })

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('salary.employee_title')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="space-y-1">
          <Label htmlFor="employee">{t('salary.employee')}</Label>
          <Select
            id="employee"
            className="w-full sm:w-72"
            value={employeeId ?? ''}
            onChange={(e) => setEmployeeId(e.target.value ? Number(e.target.value) : null)}
          >
            <option value="">{t('salary.select_employee')}</option>
            {employees.map((emp) => (
              <option key={emp.id} value={emp.id}>
                {emp.employee_number} — {emp.full_name}
              </option>
            ))}
          </Select>
        </div>

        {employeeId != null && (
          <>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                if (!form.salary_component_id || !form.amount) return
                assign.mutate(form, { onSuccess: () => setForm({ ...form, amount: 0 }) })
              }}
            >
              <div className="space-y-1">
                <Label htmlFor="comp">{t('salary.component')}</Label>
                <Select
                  id="comp"
                  className="sm:w-auto"
                  value={form.salary_component_id}
                  onChange={(e) => setForm({ ...form, salary_component_id: Number(e.target.value) })}
                >
                  <option value={0}>—</option>
                  {components.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="amount">{t('salary.amount')}</Label>
                <Input
                  id="amount"
                  type="number"
                  className="w-40"
                  value={form.amount || ''}
                  onChange={(e) => setForm({ ...form, amount: Number(e.target.value) })}
                />
              </div>
              <div className="space-y-1">
                <Label htmlFor="eff">{t('salary.effective_date')}</Label>
                <Input
                  id="eff"
                  type="date"
                  value={form.effective_date}
                  onChange={(e) => setForm({ ...form, effective_date: e.target.value })}
                />
              </div>
              <Button type="submit" disabled={assign.isPending}>
                {t('salary.assign')}
              </Button>
            </form>

            <div className="rounded-md border overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>{t('salary.component')}</TableHead>
                    <TableHead className="text-right">{t('salary.amount')}</TableHead>
                    <TableHead>{t('salary.effective_date')}</TableHead>
                    <TableHead className="text-right">{t('payroll.actions')}</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {assignments.length === 0 ? (
                    <TableRow>
                      <TableCell colSpan={4} className="text-muted-foreground">
                        {t('common.empty')}
                      </TableCell>
                    </TableRow>
                  ) : (
                    assignments.map((a) => (
                      <TableRow key={a.id}>
                        <TableCell>{a.component?.name ?? a.salary_component_id}</TableCell>
                        <TableCell className="text-right">{rupiah(a.amount)}</TableCell>
                        <TableCell>{a.effective_date ?? '—'}</TableCell>
                        <TableCell className="text-right">
                          <Button variant="ghost" size="sm" onClick={() => remove.mutate(a.id)}>
                            {t('salary.delete')}
                          </Button>
                        </TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
              </Table>
            </div>
          </>
        )}
      </CardContent>
    </Card>
  )
}

export function SalaryConfigPage() {
  const { t } = useTranslation()
  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('salary.title')}</h1>
      <ComponentsSection />
      <EmployeeSalarySection />
    </div>
  )
}
