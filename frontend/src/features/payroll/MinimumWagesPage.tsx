import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useMinimumWages } from './config-api'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'

const rupiah = (v: number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(v)

export function MinimumWagesPage() {
  const { t } = useTranslation()
  const [year, setYear] = useState(new Date().getFullYear())
  const { data: rows = [], isLoading } = useMinimumWages(year)

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('umw.title')}</h1>

      <div className="flex items-end gap-3">
        <div className="space-y-1">
          <Label htmlFor="year">{t('payroll.year')}</Label>
          <Input
            id="year"
            type="number"
            className="w-28"
            value={year}
            onChange={(e) => setYear(Number(e.target.value))}
          />
        </div>
      </div>

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('umw.region')}</TableHead>
              <TableHead>{t('umw.level')}</TableHead>
              <TableHead className="text-right">{t('umw.amount')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {isLoading ? (
              <TableRow>
                <TableCell colSpan={3} className="text-muted-foreground">
                  {t('common.loading')}
                </TableCell>
              </TableRow>
            ) : rows.length === 0 ? (
              <TableRow>
                <TableCell colSpan={3} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              rows.map((r) => (
                <TableRow key={r.region_code}>
                  <TableCell className="font-medium">{r.region_name}</TableCell>
                  <TableCell>{r.level}</TableCell>
                  <TableCell className="text-right">{rupiah(r.amount)}</TableCell>
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>
    </div>
  )
}
