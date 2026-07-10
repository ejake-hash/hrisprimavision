import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Plus, Trash2 } from 'lucide-react'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import {
  useDepartments, useDeleteDepartment, useSaveDepartment,
  useUnits, useDeleteUnit, useSaveUnit,
  useJobLevels, useDeleteJobLevel, useSaveJobLevel,
  usePositions, useDeletePosition, useSavePosition,
} from './org-api'

const APPROVAL_ROLES = ['unit_head', 'section_head', 'division_head', 'director']

function DeleteBtn({ onClick, pending }: { onClick: () => void; pending: boolean }) {
  const { t } = useTranslation()
  return (
    <Button variant="ghost" size="icon" aria-label={t('org.add')} disabled={pending} onClick={onClick}>
      <Trash2 className="h-4 w-4" />
    </Button>
  )
}

function JobLevelsSection() {
  const { t } = useTranslation()
  const { data = [] } = useJobLevels()
  const save = useSaveJobLevel()
  const del = useDeleteJobLevel()
  const [name, setName] = useState('')
  const [rank, setRank] = useState('')
  const [ar, setAr] = useState('')

  const add = (e: React.FormEvent) => {
    e.preventDefault()
    if (!name.trim()) return
    save.mutate({ name, rank: rank ? Number(rank) : 0, approval_role: ar || null }, {
      onSuccess: () => { setName(''); setRank(''); setAr('') },
    })
  }

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('org.job_levels')}</CardTitle></CardHeader>
      <CardContent className="space-y-4">
        <form className="flex flex-wrap items-end gap-2" onSubmit={add}>
          <div className="space-y-1"><Label>{t('org.name')}</Label><Input className="w-full sm:w-44" value={name} onChange={(e) => setName(e.target.value)} required /></div>
          <div className="space-y-1"><Label>{t('org.rank')}</Label><Input type="number" min="0" className="w-full sm:w-24" value={rank} onChange={(e) => setRank(e.target.value)} /></div>
          <div className="space-y-1"><Label>{t('org.approval_role')}</Label>
            <Select className="w-full sm:w-40" value={ar} onChange={(e) => setAr(e.target.value)}>
              <option value="">—</option>{APPROVAL_ROLES.map((x) => <option key={x} value={x}>{t(`org.ar_${x}`)}</option>)}
            </Select>
          </div>
          <Button type="submit" disabled={save.isPending}><Plus className="h-4 w-4" /> {t('org.add')}</Button>
        </form>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader><TableRow><TableHead>{t('org.name')}</TableHead><TableHead className="text-right">{t('org.rank')}</TableHead><TableHead>{t('org.approval_role')}</TableHead><TableHead /></TableRow></TableHeader>
            <TableBody>
              {data.length === 0 ? <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('org.empty')}</TableCell></TableRow>
                : data.map((l) => (
                  <TableRow key={l.id}>
                    <TableCell className="font-medium">{l.name}</TableCell>
                    <TableCell className="text-right tabular-nums">{l.rank ?? 0}</TableCell>
                    <TableCell>{l.approval_role ? t(`org.ar_${l.approval_role}`) : '—'}</TableCell>
                    <TableCell className="text-right"><DeleteBtn pending={del.isPending} onClick={() => del.mutate(l.id)} /></TableCell>
                  </TableRow>
                ))}
            </TableBody>
          </Table>
        </div>
        {del.isError && <p className="text-destructive text-sm">{t('org.delete_error')}</p>}
      </CardContent>
    </Card>
  )
}

function DepartmentsSection() {
  const { t } = useTranslation()
  const { data = [] } = useDepartments()
  const save = useSaveDepartment()
  const del = useDeleteDepartment()
  const [code, setCode] = useState('')
  const [name, setName] = useState('')
  const [parentId, setParentId] = useState('')

  const add = (e: React.FormEvent) => {
    e.preventDefault()
    if (!code.trim() || !name.trim()) return
    save.mutate({ code, name, parent_id: parentId ? Number(parentId) : null }, {
      onSuccess: () => { setCode(''); setName(''); setParentId('') },
    })
  }
  const nameOf = (id: number | null) => data.find((d) => d.id === id)?.name ?? '—'

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('org.departments')}</CardTitle></CardHeader>
      <CardContent className="space-y-4">
        <form className="flex flex-wrap items-end gap-2" onSubmit={add}>
          <div className="space-y-1"><Label>{t('org.code')}</Label><Input className="w-full sm:w-28" value={code} onChange={(e) => setCode(e.target.value)} required /></div>
          <div className="space-y-1"><Label>{t('org.name')}</Label><Input className="w-full sm:w-52" value={name} onChange={(e) => setName(e.target.value)} required /></div>
          <div className="space-y-1"><Label>{t('org.parent')}</Label>
            <Select className="w-full sm:w-44" value={parentId} onChange={(e) => setParentId(e.target.value)}>
              <option value="">—</option>{data.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
            </Select>
          </div>
          <Button type="submit" disabled={save.isPending}><Plus className="h-4 w-4" /> {t('org.add')}</Button>
        </form>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader><TableRow><TableHead>{t('org.code')}</TableHead><TableHead>{t('org.name')}</TableHead><TableHead>{t('org.parent')}</TableHead><TableHead /></TableRow></TableHeader>
            <TableBody>
              {data.length === 0 ? <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('org.empty')}</TableCell></TableRow>
                : data.map((dep) => (
                  <TableRow key={dep.id}>
                    <TableCell className="font-medium">{dep.code}</TableCell>
                    <TableCell>{dep.name}</TableCell>
                    <TableCell>{nameOf(dep.parent_id)}</TableCell>
                    <TableCell className="text-right"><DeleteBtn pending={del.isPending} onClick={() => del.mutate(dep.id)} /></TableCell>
                  </TableRow>
                ))}
            </TableBody>
          </Table>
        </div>
        {del.isError && <p className="text-destructive text-sm">{t('org.delete_error')}</p>}
      </CardContent>
    </Card>
  )
}

function UnitsSection() {
  const { t } = useTranslation()
  const { data = [] } = useUnits()
  const { data: departments = [] } = useDepartments()
  const save = useSaveUnit()
  const del = useDeleteUnit()
  const [code, setCode] = useState('')
  const [name, setName] = useState('')
  const [deptId, setDeptId] = useState('')

  const add = (e: React.FormEvent) => {
    e.preventDefault()
    if (!code.trim() || !name.trim()) return
    save.mutate({ code, name, department_id: deptId ? Number(deptId) : null }, {
      onSuccess: () => { setCode(''); setName(''); setDeptId('') },
    })
  }
  const deptName = (id: number | null) => departments.find((d) => d.id === id)?.name ?? '—'

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('org.units')}</CardTitle></CardHeader>
      <CardContent className="space-y-4">
        <form className="flex flex-wrap items-end gap-2" onSubmit={add}>
          <div className="space-y-1"><Label>{t('org.code')}</Label><Input className="w-full sm:w-28" value={code} onChange={(e) => setCode(e.target.value)} required /></div>
          <div className="space-y-1"><Label>{t('org.name')}</Label><Input className="w-full sm:w-52" value={name} onChange={(e) => setName(e.target.value)} required /></div>
          <div className="space-y-1"><Label>{t('org.department')}</Label>
            <Select className="w-full sm:w-44" value={deptId} onChange={(e) => setDeptId(e.target.value)}>
              <option value="">—</option>{departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
            </Select>
          </div>
          <Button type="submit" disabled={save.isPending}><Plus className="h-4 w-4" /> {t('org.add')}</Button>
        </form>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader><TableRow><TableHead>{t('org.code')}</TableHead><TableHead>{t('org.name')}</TableHead><TableHead>{t('org.department')}</TableHead><TableHead /></TableRow></TableHeader>
            <TableBody>
              {data.length === 0 ? <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('org.empty')}</TableCell></TableRow>
                : data.map((u) => (
                  <TableRow key={u.id}>
                    <TableCell className="font-medium">{u.code}</TableCell>
                    <TableCell>{u.name}</TableCell>
                    <TableCell>{deptName(u.department_id)}</TableCell>
                    <TableCell className="text-right"><DeleteBtn pending={del.isPending} onClick={() => del.mutate(u.id)} /></TableCell>
                  </TableRow>
                ))}
            </TableBody>
          </Table>
        </div>
        {del.isError && <p className="text-destructive text-sm">{t('org.delete_error')}</p>}
      </CardContent>
    </Card>
  )
}

function PositionsSection() {
  const { t } = useTranslation()
  const { data = [] } = usePositions()
  const { data: departments = [] } = useDepartments()
  const { data: levels = [] } = useJobLevels()
  const save = useSavePosition()
  const del = useDeletePosition()
  const [title, setTitle] = useState('')
  const [deptId, setDeptId] = useState('')
  const [levelId, setLevelId] = useState('')

  const add = (e: React.FormEvent) => {
    e.preventDefault()
    if (!title.trim()) return
    save.mutate({ title, department_id: deptId ? Number(deptId) : null, job_level_id: levelId ? Number(levelId) : null }, {
      onSuccess: () => { setTitle(''); setDeptId(''); setLevelId('') },
    })
  }
  const deptName = (id: number | null) => departments.find((d) => d.id === id)?.name ?? '—'
  const levelName = (id: number | null) => levels.find((l) => l.id === id)?.name ?? '—'

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('org.positions')}</CardTitle></CardHeader>
      <CardContent className="space-y-4">
        <form className="flex flex-wrap items-end gap-2" onSubmit={add}>
          <div className="space-y-1"><Label>{t('org.position_title')}</Label><Input className="w-full sm:w-52" value={title} onChange={(e) => setTitle(e.target.value)} required /></div>
          <div className="space-y-1"><Label>{t('org.department')}</Label>
            <Select className="w-full sm:w-44" value={deptId} onChange={(e) => setDeptId(e.target.value)}>
              <option value="">—</option>{departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
            </Select>
          </div>
          <div className="space-y-1"><Label>{t('org.level')}</Label>
            <Select className="w-full sm:w-36" value={levelId} onChange={(e) => setLevelId(e.target.value)}>
              <option value="">—</option>{levels.map((l) => <option key={l.id} value={l.id}>{l.name}</option>)}
            </Select>
          </div>
          <Button type="submit" disabled={save.isPending}><Plus className="h-4 w-4" /> {t('org.add')}</Button>
        </form>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader><TableRow><TableHead>{t('org.position_title')}</TableHead><TableHead>{t('org.department')}</TableHead><TableHead>{t('org.level')}</TableHead><TableHead /></TableRow></TableHeader>
            <TableBody>
              {data.length === 0 ? <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('org.empty')}</TableCell></TableRow>
                : data.map((p) => (
                  <TableRow key={p.id}>
                    <TableCell className="font-medium">{p.title}</TableCell>
                    <TableCell>{deptName(p.department_id)}</TableCell>
                    <TableCell>{levelName(p.job_level_id)}</TableCell>
                    <TableCell className="text-right"><DeleteBtn pending={del.isPending} onClick={() => del.mutate(p.id)} /></TableCell>
                  </TableRow>
                ))}
            </TableBody>
          </Table>
        </div>
        {del.isError && <p className="text-destructive text-sm">{t('org.delete_error')}</p>}
      </CardContent>
    </Card>
  )
}

export function OrgPage() {
  const { t } = useTranslation()
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('org.title')}</h1>
        <p className="text-muted-foreground text-sm">{t('org.subtitle')}</p>
      </div>
      <JobLevelsSection />
      <DepartmentsSection />
      <UnitsSection />
      <PositionsSection />
    </div>
  )
}
