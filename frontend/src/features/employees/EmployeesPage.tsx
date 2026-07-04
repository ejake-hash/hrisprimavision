import { useState } from 'react'
import { createColumnHelper, flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table'
import { useTranslation } from 'react-i18next'
import { useEmployees } from './api'
import type { Employee } from './types'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'

const column = createColumnHelper<Employee>()

const columns = [
  column.accessor('employee_number', { header: 'No. Karyawan' }),
  column.accessor('full_name', { header: 'Nama' }),
  column.accessor((row) => row.department?.name ?? '—', { id: 'department', header: 'Departemen' }),
  column.accessor((row) => row.position?.title ?? '—', { id: 'position', header: 'Jabatan' }),
  column.accessor('status', { header: 'Status' }),
]

export function EmployeesPage() {
  const { t } = useTranslation()
  const [cursor, setCursor] = useState<string | null>(null)
  const [history, setHistory] = useState<string[]>([])
  const { data, isLoading, isError } = useEmployees(cursor)

  const rows = data?.data ?? []
  const nextCursor = data?.meta?.next_cursor ?? null

  const table = useReactTable({ data: rows, columns, getCoreRowModel: getCoreRowModel() })

  const goNext = () => {
    if (!nextCursor) return
    setHistory((h) => [...h, cursor ?? ''])
    setCursor(nextCursor)
  }

  const goPrev = () => {
    setHistory((h) => {
      const prev = h[h.length - 1] ?? ''
      setCursor(prev || null)
      return h.slice(0, -1)
    })
  }

  return (
    <div className="space-y-4">
      <h1 className="text-2xl font-bold tracking-tight">{t('employees.title')}</h1>

      {isError && <p className="text-destructive text-sm">{t('employees.load_error')}</p>}

      <div className="rounded-md border">
        <Table>
          <TableHeader>
            {table.getHeaderGroups().map((group) => (
              <TableRow key={group.id}>
                {group.headers.map((header) => (
                  <TableHead key={header.id}>
                    {flexRender(header.column.columnDef.header, header.getContext())}
                  </TableHead>
                ))}
              </TableRow>
            ))}
          </TableHeader>
          <TableBody>
            {isLoading ? (
              <TableRow>
                <TableCell colSpan={columns.length} className="text-muted-foreground">
                  {t('common.loading')}
                </TableCell>
              </TableRow>
            ) : rows.length === 0 ? (
              <TableRow>
                <TableCell colSpan={columns.length} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              table.getRowModel().rows.map((row) => (
                <TableRow key={row.id}>
                  {row.getVisibleCells().map((cell) => (
                    <TableCell key={cell.id}>
                      {flexRender(cell.column.columnDef.cell, cell.getContext())}
                    </TableCell>
                  ))}
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>

      <div className="flex gap-2">
        <Button variant="outline" size="sm" disabled={history.length === 0} onClick={goPrev}>
          {t('common.prev')}
        </Button>
        <Button variant="outline" size="sm" disabled={!nextCursor} onClick={goNext}>
          {t('common.next')}
        </Button>
      </div>
    </div>
  )
}
