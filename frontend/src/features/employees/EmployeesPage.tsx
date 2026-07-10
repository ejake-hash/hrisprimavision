import { useEffect, useState } from 'react'
import { createColumnHelper, flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table'
import { useTranslation } from 'react-i18next'
import { Download, Plus, Search, Upload, X } from 'lucide-react'
import {
  downloadEmployeeTemplate,
  downloadEmployeesExport,
  useCreateEmployee,
  useEmployees,
  useImportEmployees,
  useUploadEmployeePhoto,
  type EmployeeFilters,
  type EmployeeInput,
} from './api'
import { useBranches, useDepartments, usePositions } from '@/features/org/org-api'
import type { Employee } from './types'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { useCan } from '@/lib/can'

const column = createColumnHelper<Employee>()

const columns = [
  column.accessor('employee_number', { header: 'No. Karyawan' }),
  column.accessor('full_name', { header: 'Nama' }),
  column.accessor((row) => row.department?.name ?? '—', { id: 'department', header: 'Departemen' }),
  column.accessor((row) => row.position?.title ?? '—', { id: 'position', header: 'Jabatan' }),
  column.accessor('status', { header: 'Status' }),
]

const PTKP = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3']

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

const emptyForm = {
  employee_number: '', full_name: '', join_date: new Date().toISOString().slice(0, 10),
  gender: '', birth_place: '', birth_date: '', marital_status: '', religion: '',
  email: '', phone: '', address: '', nik: '', npwp: '', ptkp_status: '',
  employment_status: '', status: 'active',
  branch_id: '', department_id: '', position_id: '', manager_id: '',
  almamater: '', instagram: '', tiktok: '',
}

const ORG_FK = ['branch_id', 'department_id', 'position_id', 'manager_id']

/** Personal attributes stored in the employee `custom_fields` bag rather than as columns. */
const CUSTOM_FIELDS = ['almamater', 'instagram', 'tiktok'] as const

function CreateEmployeeForm({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation()
  const create = useCreateEmployee()
  const uploadPhoto = useUploadEmployeePhoto()
  const { data: branches = [] } = useBranches()
  const { data: departments = [] } = useDepartments()
  const { data: positions = [] } = usePositions()
  const { data: employeePage } = useEmployees(null)
  const managers = employeePage?.data ?? []
  const [f, setF] = useState({ ...emptyForm })
  const set = (k: keyof typeof emptyForm, v: string) => setF((p) => ({ ...p, [k]: v }))

  // Selected photo file + a live object-URL preview (revoked on change/unmount).
  const [photo, setPhoto] = useState<File | null>(null)
  const [photoPreview, setPhotoPreview] = useState<string | null>(null)
  useEffect(() => {
    if (!photo) return setPhotoPreview(null)
    const url = URL.createObjectURL(photo)
    setPhotoPreview(url)
    return () => URL.revokeObjectURL(url)
  }, [photo])

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    if (!f.employee_number.trim() || !f.full_name.trim() || !f.join_date) return
    // Drop empty optionals; coerce org FK ids to numbers; route custom attributes into custom_fields.
    const base: Record<string, unknown> = {}
    const custom: Record<string, string> = {}
    for (const [k, v] of Object.entries(f)) {
      if (v === '') continue
      if ((CUSTOM_FIELDS as readonly string[]).includes(k)) custom[k] = v
      else base[k] = ORG_FK.includes(k) ? Number(v) : v
    }
    const payload = {
      ...base,
      ...(Object.keys(custom).length ? { custom_fields: custom } : {}),
    } as unknown as EmployeeInput
    // The photo can only attach once the employee exists — upload it right after create.
    create.mutate(payload, {
      onSuccess: (created) => {
        if (photo) uploadPhoto.mutate({ id: created.id, file: photo }, { onSuccess: onDone, onError: onDone })
        else onDone()
      },
    })
  }

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('employees.new_title')}</CardTitle></CardHeader>
      <CardContent>
        <form className="space-y-5" onSubmit={submit}>
          {/* Required */}
          <div className="grid gap-3 sm:grid-cols-3">
            <div className="space-y-1">
              <Label htmlFor="emp-num">{t('employees.f_number')} *</Label>
              <Input id="emp-num" value={f.employee_number} onChange={(e) => set('employee_number', e.target.value)} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="emp-name">{t('employees.f_name')} *</Label>
              <Input id="emp-name" value={f.full_name} onChange={(e) => set('full_name', e.target.value)} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="emp-join">{t('employees.f_join_date')} *</Label>
              <Input id="emp-join" type="date" value={f.join_date} onChange={(e) => set('join_date', e.target.value)} required />
            </div>
          </div>

          {/* Foto */}
          <div className="flex items-center gap-4">
            <div className="bg-muted h-20 w-20 shrink-0 overflow-hidden rounded-full">
              {photoPreview ? (
                <img src={photoPreview} alt="" className="h-full w-full object-cover" />
              ) : (
                <div className="text-muted-foreground flex h-full w-full items-center justify-center text-xs">{t('employees.f_photo')}</div>
              )}
            </div>
            <div className="space-y-1">
              <Label htmlFor="emp-photo">{t('employees.f_photo')}</Label>
              <Input id="emp-photo" type="file" accept="image/*" className="max-w-xs cursor-pointer" onChange={(e) => setPhoto(e.target.files?.[0] ?? null)} />
              <p className="text-muted-foreground text-xs">{t('employees.photo_hint')}</p>
            </div>
          </div>

          {/* Identity */}
          <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wider uppercase">{t('employees.sec_identity')}</p>
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="space-y-1">
                <Label htmlFor="emp-gender">{t('employees.f_gender')}</Label>
                <Select id="emp-gender" value={f.gender} onChange={(e) => set('gender', e.target.value)}>
                  <option value="">—</option>
                  <option value="M">{t('employees.f_male')}</option>
                  <option value="F">{t('employees.f_female')}</option>
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-bp">{t('employees.f_birth_place')}</Label>
                <Input id="emp-bp" value={f.birth_place} onChange={(e) => set('birth_place', e.target.value)} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-bd">{t('employees.f_birth_date')}</Label>
                <Input id="emp-bd" type="date" value={f.birth_date} onChange={(e) => set('birth_date', e.target.value)} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-marital">{t('employees.f_marital')}</Label>
                <Input id="emp-marital" value={f.marital_status} onChange={(e) => set('marital_status', e.target.value)} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-rel">{t('employees.f_religion')}</Label>
                <Input id="emp-rel" value={f.religion} onChange={(e) => set('religion', e.target.value)} />
              </div>
            </div>
          </div>

          {/* Contact */}
          <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wider uppercase">{t('employees.sec_contact')}</p>
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="space-y-1">
                <Label htmlFor="emp-email">{t('employees.f_email')}</Label>
                <Input id="emp-email" type="email" value={f.email} onChange={(e) => set('email', e.target.value)} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-phone">{t('employees.f_phone')}</Label>
                <Input id="emp-phone" value={f.phone} onChange={(e) => set('phone', e.target.value)} />
              </div>
              <div className="space-y-1 sm:col-span-3">
                <Label htmlFor="emp-addr">{t('employees.f_address')}</Label>
                <Input id="emp-addr" value={f.address} onChange={(e) => set('address', e.target.value)} />
              </div>
            </div>
          </div>

          {/* Almamater & Media Sosial */}
          <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wider uppercase">{t('employees.sec_social')}</p>
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="space-y-1 sm:col-span-3">
                <Label htmlFor="emp-alma">{t('employees.f_almamater')}</Label>
                <Input id="emp-alma" value={f.almamater} onChange={(e) => set('almamater', e.target.value)} />
              </div>
              {CUSTOM_FIELDS.filter((k) => k !== 'almamater').map((k) => (
                <div key={k} className="space-y-1">
                  <Label htmlFor={`emp-${k}`}>{t(`employees.f_${k}`)}</Label>
                  <Input id={`emp-${k}`} value={f[k]} onChange={(e) => set(k, e.target.value)} />
                </div>
              ))}
            </div>
          </div>

          {/* Tax & BPJS */}
          <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wider uppercase">{t('employees.sec_tax')}</p>
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="space-y-1">
                <Label htmlFor="emp-nik">{t('employees.f_nik')}</Label>
                <Input id="emp-nik" inputMode="numeric" maxLength={16} value={f.nik} onChange={(e) => set('nik', e.target.value)} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-npwp">{t('employees.f_npwp')}</Label>
                <Input id="emp-npwp" value={f.npwp} onChange={(e) => set('npwp', e.target.value)} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-ptkp">{t('employees.f_ptkp')}</Label>
                <Select id="emp-ptkp" value={f.ptkp_status} onChange={(e) => set('ptkp_status', e.target.value)}>
                  <option value="">—</option>
                  {PTKP.map((p) => <option key={p} value={p}>{p}</option>)}
                </Select>
              </div>
            </div>
          </div>

          {/* Employment */}
          <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wider uppercase">{t('employees.sec_employment')}</p>
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="space-y-1">
                <Label htmlFor="emp-es">{t('employees.f_employment')}</Label>
                <Select id="emp-es" value={f.employment_status} onChange={(e) => set('employment_status', e.target.value)}>
                  <option value="">—</option>
                  <option value="probation">{t('employees.es_probation')}</option>
                  <option value="contract">{t('employees.es_contract')}</option>
                  <option value="permanent">{t('employees.es_permanent')}</option>
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-status">{t('employees.f_status')}</Label>
                <Select id="emp-status" value={f.status} onChange={(e) => set('status', e.target.value)}>
                  <option value="active">{t('employees.st_active')}</option>
                  <option value="inactive">{t('employees.st_inactive')}</option>
                </Select>
              </div>
            </div>
          </div>

          {/* Organisasi */}
          <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wider uppercase">{t('employees.sec_org')}</p>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <div className="space-y-1">
                <Label htmlFor="emp-branch">{t('employees.f_branch')}</Label>
                <Select id="emp-branch" value={f.branch_id} onChange={(e) => set('branch_id', e.target.value)}>
                  <option value="">—</option>
                  {branches.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-dept">{t('employees.f_department')}</Label>
                <Select id="emp-dept" value={f.department_id} onChange={(e) => set('department_id', e.target.value)}>
                  <option value="">—</option>
                  {departments.map((dp) => <option key={dp.id} value={dp.id}>{dp.name}</option>)}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-pos">{t('employees.f_position')}</Label>
                <Select id="emp-pos" value={f.position_id} onChange={(e) => set('position_id', e.target.value)}>
                  <option value="">—</option>
                  {positions.map((p) => <option key={p.id} value={p.id}>{p.title}</option>)}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="emp-mgr">{t('employees.f_manager')}</Label>
                <Select id="emp-mgr" value={f.manager_id} onChange={(e) => set('manager_id', e.target.value)}>
                  <option value="">—</option>
                  {managers.map((m) => <option key={m.id} value={m.id}>{m.full_name}</option>)}
                </Select>
              </div>
            </div>
          </div>

          <p className="text-muted-foreground text-xs">{t('employees.org_note')}</p>

          <div className="flex items-center gap-3">
            <Button type="submit" disabled={create.isPending || uploadPhoto.isPending}>{t('employees.save')}</Button>
            <Button type="button" variant="ghost" onClick={onDone}>{t('employees.cancel')}</Button>
            {create.isError && <span className="text-destructive text-sm">{apiError(create.error, t('employees.save_error'))}</span>}
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

/** Debounce a rapidly-changing value (e.g. the search box) to limit API traffic. */
function useDebounced<T>(value: T, delay = 300): T {
  const [debounced, setDebounced] = useState(value)
  useEffect(() => {
    const id = setTimeout(() => setDebounced(value), delay)
    return () => clearTimeout(id)
  }, [value, delay])
  return debounced
}

function ImportPanel({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation()
  const importer = useImportEmployees()
  const [file, setFile] = useState<File | null>(null)
  const result = importer.data

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    if (file) importer.mutate(file)
  }

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('employees.import_title')}</CardTitle></CardHeader>
      <CardContent className="space-y-4">
        <p className="text-muted-foreground text-sm">{t('employees.import_help')}</p>
        <Button type="button" variant="outline" size="sm" onClick={() => downloadEmployeeTemplate()}>
          <Download className="h-4 w-4" /> {t('employees.import_template')}
        </Button>
        <form className="flex flex-wrap items-center gap-3" onSubmit={submit}>
          <Input
            type="file"
            accept=".xlsx,.xls,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
            className="max-w-xs cursor-pointer"
            onChange={(e) => setFile(e.target.files?.[0] ?? null)}
          />
          <Button type="submit" disabled={!file || importer.isPending}>
            {importer.isPending ? t('employees.import_running') : t('employees.import_submit')}
          </Button>
          <Button type="button" variant="ghost" onClick={onDone}>{t('employees.cancel')}</Button>
        </form>

        {importer.isError && <p className="text-destructive text-sm">{t('employees.import_error')}</p>}

        {result && (
          <div className="space-y-2 text-sm">
            <p className="text-foreground font-medium">
              {t('employees.import_result', { created: result.created, failed: result.failed })}
            </p>
            {result.errors.length > 0 && (
              <ul className="max-h-56 space-y-1 overflow-y-auto rounded-md border p-3">
                {result.errors.map((err, i) => (
                  <li key={i} className="text-destructive">
                    {t('employees.import_row', { row: err.row })}: {err.messages.join('; ')}
                  </li>
                ))}
              </ul>
            )}
          </div>
        )}
      </CardContent>
    </Card>
  )
}

export function EmployeesPage() {
  const { t } = useTranslation()
  const canCreate = useCan('employee.create')
  const canExport = useCan('employee.export')
  const [showForm, setShowForm] = useState(false)
  const [showImport, setShowImport] = useState(false)

  // Filters — search is debounced to avoid a request per keystroke.
  const [search, setSearch] = useState('')
  const debouncedSearch = useDebounced(search)
  const [deptId, setDeptId] = useState('')
  const [posId, setPosId] = useState('')
  const [status, setStatus] = useState('')
  const [empStatus, setEmpStatus] = useState('')

  const { data: departments = [] } = useDepartments()
  const { data: positions = [] } = usePositions()

  const filters: EmployeeFilters = {
    search: debouncedSearch,
    department_id: deptId,
    position_id: posId,
    status,
    employment_status: empStatus,
  }
  const hasFilters = Boolean(debouncedSearch || deptId || posId || status || empStatus)

  const [cursor, setCursor] = useState<string | null>(null)
  const [history, setHistory] = useState<string[]>([])

  // A new filter set is a new result set — restart pagination from the first page.
  useEffect(() => {
    setCursor(null)
    setHistory([])
  }, [debouncedSearch, deptId, posId, status, empStatus])

  const { data, isLoading, isError } = useEmployees(cursor, filters)

  const rows = data?.data ?? []
  const nextCursor = data?.meta?.next_cursor ?? null

  const table = useReactTable({ data: rows, columns, getCoreRowModel: getCoreRowModel() })

  const resetFilters = () => {
    setSearch('')
    setDeptId('')
    setPosId('')
    setStatus('')
    setEmpStatus('')
  }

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
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-2xl font-bold tracking-tight">{t('employees.title')}</h1>
        <div className="flex flex-wrap items-center gap-2">
          {canExport && (
            <Button variant="outline" size="sm" onClick={() => downloadEmployeesExport(filters)}>
              <Download className="h-4 w-4" /> {t('employees.export')}
            </Button>
          )}
          {canCreate && !showForm && (
            <Button
              variant="outline"
              size="sm"
              onClick={() => setShowImport((s) => !s)}
            >
              <Upload className="h-4 w-4" /> {t('employees.import')}
            </Button>
          )}
          {canCreate && !showForm && (
            <Button onClick={() => { setShowForm(true); setShowImport(false) }}>
              <Plus className="h-4 w-4" /> {t('employees.add')}
            </Button>
          )}
        </div>
      </div>

      {canCreate && showImport && !showForm && <ImportPanel onDone={() => setShowImport(false)} />}

      {canCreate && showForm && <CreateEmployeeForm onDone={() => setShowForm(false)} />}

      {/* Search + column filters */}
      <div className="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center">
        <div className="relative w-full lg:max-w-xs">
          <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2" />
          <Input
            className="pl-9"
            placeholder={t('employees.search_placeholder')}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>
        <Select className="lg:w-52" value={deptId} onChange={(e) => setDeptId(e.target.value)}>
          <option value="">{t('employees.filter_all_dept')}</option>
          {departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
        </Select>
        <Select className="lg:w-52" value={posId} onChange={(e) => setPosId(e.target.value)}>
          <option value="">{t('employees.filter_all_pos')}</option>
          {positions.map((p) => <option key={p.id} value={p.id}>{p.title}</option>)}
        </Select>
        <Select className="lg:w-44" value={empStatus} onChange={(e) => setEmpStatus(e.target.value)}>
          <option value="">{t('employees.filter_all_employment')}</option>
          <option value="probation">{t('employees.es_probation')}</option>
          <option value="contract">{t('employees.es_contract')}</option>
          <option value="permanent">{t('employees.es_permanent')}</option>
        </Select>
        <Select className="lg:w-40" value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">{t('employees.filter_all_status')}</option>
          <option value="active">{t('employees.st_active')}</option>
          <option value="inactive">{t('employees.st_inactive')}</option>
        </Select>
        {hasFilters && (
          <Button variant="ghost" size="sm" onClick={resetFilters}>
            <X className="h-4 w-4" /> {t('employees.filter_reset')}
          </Button>
        )}
      </div>

      {isError && <p className="text-destructive text-sm">{t('employees.load_error')}</p>}

      <div className="rounded-md border overflow-x-auto">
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
