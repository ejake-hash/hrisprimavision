import { useEffect, useState } from 'react'

import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'

import { useSaveSettings, useSettings } from './settings-api'

type CatRow = { code: string; basis: string; rate: string; taxable: boolean; label: string }

type FormState = {
  cutoffDay: string
  shiftAware: boolean
  defaultStart: string
  graceMinutes: string
  statuses: string
  unit: string
  loyalty: string
  divisor: string
  maxWorkdayHours: string
  categories: CatRow[]
  deductAlpa: boolean
  deductLate: boolean
  alpaPerDay: string
  latePerMinute: string
  minutesPerWorkday: string
  alpaStatuses: string
  employmentStatuses: string
}

const BASES = ['pp35', 'per_minute', 'per_hour', 'per_day', 'leave_credit']

const numOrNull = (s: string) => (s.trim() === '' ? null : Number(s))
const splitList = (s: string) => s.split(',').map((x) => x.trim()).filter(Boolean)
const joinList = (a: unknown) => (Array.isArray(a) ? a.join(', ') : '')

function hydrate(v: Record<string, unknown>): FormState {
  const cats = (v['overtime.categories'] ?? {}) as Record<string, { basis?: string; rate?: unknown; taxable?: boolean; label?: string }>
  return {
    cutoffDay: v['payroll.cutoff_day'] == null ? '' : String(v['payroll.cutoff_day']),
    shiftAware: Boolean(v['attendance.shift_aware']),
    defaultStart: String(v['attendance.default_start'] ?? '08:00'),
    graceMinutes: String(v['attendance.grace_minutes'] ?? 0),
    statuses: joinList(v['attendance.statuses']),
    unit: String(v['overtime.unit'] ?? 'hours'),
    loyalty: String(v['overtime.loyalty_deduction_minutes'] ?? 0),
    divisor: String(v['overtime.hours_divisor'] ?? 173),
    maxWorkdayHours: v['overtime.max_workday_hours'] == null ? '' : String(v['overtime.max_workday_hours']),
    categories: Object.entries(cats).map(([code, c]) => ({
      code,
      basis: c.basis ?? 'pp35',
      rate: c.rate == null ? '' : String(c.rate),
      taxable: c.taxable !== false,
      label: c.label ?? code,
    })),
    deductAlpa: Boolean(v['payroll.deduct_alpa']),
    deductLate: Boolean(v['payroll.deduct_late']),
    alpaPerDay: v['payroll.alpa_deduction_per_day'] == null ? '' : String(v['payroll.alpa_deduction_per_day']),
    latePerMinute: v['payroll.late_deduction_per_minute'] == null ? '' : String(v['payroll.late_deduction_per_minute']),
    minutesPerWorkday: String(v['payroll.minutes_per_workday'] ?? 480),
    alpaStatuses: joinList(v['payroll.alpa_statuses']),
    employmentStatuses: joinList(v['employee.employment_statuses']),
  }
}

function toPayload(f: FormState): Record<string, unknown> {
  const categories: Record<string, unknown> = {}
  for (const r of f.categories) {
    const code = r.code.trim()
    if (!code) continue
    categories[code] = {
      basis: r.basis,
      rate: r.rate.trim() === '' ? null : Number(r.rate),
      taxable: r.taxable,
      label: r.label.trim() || code,
    }
  }
  return {
    'payroll.cutoff_day': numOrNull(f.cutoffDay),
    'attendance.shift_aware': f.shiftAware,
    'attendance.default_start': f.defaultStart,
    'attendance.grace_minutes': Number(f.graceMinutes || 0),
    'attendance.statuses': splitList(f.statuses),
    'overtime.unit': f.unit,
    'overtime.loyalty_deduction_minutes': Number(f.loyalty || 0),
    'overtime.hours_divisor': Number(f.divisor || 173),
    'overtime.max_workday_hours': numOrNull(f.maxWorkdayHours),
    'overtime.categories': categories,
    'payroll.deduct_alpa': f.deductAlpa,
    'payroll.deduct_late': f.deductLate,
    'payroll.alpa_deduction_per_day': numOrNull(f.alpaPerDay),
    'payroll.late_deduction_per_minute': numOrNull(f.latePerMinute),
    'payroll.minutes_per_workday': Number(f.minutesPerWorkday || 480),
    'payroll.alpa_statuses': splitList(f.alpaStatuses),
    'employee.employment_statuses': splitList(f.employmentStatuses),
  }
}

function Field({ label, hint, children }: { label: string; hint?: string; children: React.ReactNode }) {
  return (
    <div className="space-y-1">
      <Label>{label}</Label>
      {children}
      {hint && <p className="text-muted-foreground text-xs">{hint}</p>}
    </div>
  )
}

function Check({ label, checked, onChange }: { label: string; checked: boolean; onChange: (v: boolean) => void }) {
  return (
    <label className="flex items-center gap-2 text-sm">
      <input type="checkbox" checked={checked} onChange={(e) => onChange(e.target.checked)} />
      {label}
    </label>
  )
}

export function SettingsPage() {
  const { data, isLoading } = useSettings()
  const save = useSaveSettings()
  const [form, setForm] = useState<FormState | null>(null)

  useEffect(() => {
    if (data && form === null) setForm(hydrate(data.values))
  }, [data, form])

  if (isLoading || !form) {
    return <p className="text-muted-foreground text-sm">Memuat pengaturan…</p>
  }

  const set = <K extends keyof FormState>(key: K, value: FormState[K]) => setForm({ ...form, [key]: value })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    save.mutate(toPayload(form))
  }

  const addCategory = () =>
    set('categories', [...form.categories, { code: '', basis: 'pp35', rate: '', taxable: true, label: '' }])
  const updateCategory = (i: number, patch: Partial<CatRow>) =>
    set('categories', form.categories.map((r, idx) => (idx === i ? { ...r, ...patch } : r)))
  const removeCategory = (i: number) =>
    set('categories', form.categories.filter((_, idx) => idx !== i))

  return (
    <form onSubmit={submit} className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Aturan &amp; Kebijakan</h1>
          <p className="text-muted-foreground text-sm">
            Konfigurasi aturan penggajian, absensi, dan lembur khusus perusahaan ini. Kosongkan untuk memakai bawaan.
          </p>
        </div>
        <div className="flex items-center gap-3">
          {save.isSuccess && <span className="text-success text-sm">Tersimpan.</span>}
          {save.isError && <span className="text-destructive text-sm">Gagal menyimpan.</span>}
          <Button type="submit" disabled={save.isPending}>
            {save.isPending ? 'Menyimpan…' : 'Simpan Perubahan'}
          </Button>
        </div>
      </div>

      {/* Payroll */}
      <Card>
        <CardHeader>
          <CardTitle>Penggajian</CardTitle>
          <CardDescription>Periode dan potongan gaji.</CardDescription>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2">
          <Field label="Tanggal cutoff (1–31)" hint="Kosong = bulan kalender. Mis. 25 → periode 26 bln lalu s/d 25 bln ini.">
            <Input type="number" min="1" max="31" value={form.cutoffDay} onChange={(e) => set('cutoffDay', e.target.value)} />
          </Field>
        </CardContent>
      </Card>

      {/* Attendance */}
      <Card>
        <CardHeader>
          <CardTitle>Absensi</CardTitle>
          <CardDescription>Penilaian keterlambatan dan daftar status.</CardDescription>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2">
          <Check label="Nilai telat berdasarkan shift terjadwal" checked={form.shiftAware} onChange={(v) => set('shiftAware', v)} />
          <div />
          <Field label="Jam mulai default" hint="Dipakai bila tidak ada shift (format 08:00).">
            <Input value={form.defaultStart} onChange={(e) => set('defaultStart', e.target.value)} />
          </Field>
          <Field label="Toleransi telat (menit)">
            <Input type="number" min="0" value={form.graceMinutes} onChange={(e) => set('graceMinutes', e.target.value)} />
          </Field>
          <Field label="Daftar status absensi" hint="Dipisah koma. Divalidasi saat koreksi absensi.">
            <Input value={form.statuses} onChange={(e) => set('statuses', e.target.value)} />
          </Field>
        </CardContent>
      </Card>

      {/* Overtime */}
      <Card>
        <CardHeader>
          <CardTitle>Lembur</CardTitle>
          <CardDescription>Satuan, potong loyalitas, dan kategori.</CardDescription>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Satuan lembur">
              <Select value={form.unit} onChange={(e) => set('unit', e.target.value)}>
                <option value="hours">Jam</option>
                <option value="minutes">Menit</option>
              </Select>
            </Field>
            <Field label="Potong loyalitas (menit)" hint="Menit dipotong dari tiap entri sebelum dibayar.">
              <Input type="number" min="0" value={form.loyalty} onChange={(e) => set('loyalty', e.target.value)} />
            </Field>
            <Field label="Pembagi upah/jam" hint="Standar 173 (upah sebulan ÷ 173).">
              <Input type="number" min="1" value={form.divisor} onChange={(e) => set('divisor', e.target.value)} />
            </Field>
            <Field label="Batas jam lembur/hari (PP35)" hint="Kosong = tanpa batas.">
              <Input type="number" min="1" value={form.maxWorkdayHours} onChange={(e) => set('maxWorkdayHours', e.target.value)} />
            </Field>
          </div>

          <div className="space-y-2">
            <div className="flex items-center justify-between">
              <Label>Kategori lembur</Label>
              <Button type="button" variant="outline" size="sm" onClick={addCategory}>
                + Tambah kategori
              </Button>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full min-w-[640px] text-sm">
                <thead className="text-muted-foreground text-left">
                  <tr>
                    <th className="py-1 pr-2 font-medium">Kode</th>
                    <th className="py-1 pr-2 font-medium">Basis</th>
                    <th className="py-1 pr-2 font-medium">Tarif (Rp)</th>
                    <th className="py-1 pr-2 font-medium">Kena pajak</th>
                    <th className="py-1 pr-2 font-medium">Label</th>
                    <th className="py-1" />
                  </tr>
                </thead>
                <tbody>
                  {form.categories.map((r, i) => (
                    <tr key={i} className="border-border/60 border-t">
                      <td className="py-1 pr-2">
                        <Input className="h-9 w-32" value={r.code} onChange={(e) => updateCategory(i, { code: e.target.value })} />
                      </td>
                      <td className="py-1 pr-2">
                        <Select className="h-9 w-36" value={r.basis} onChange={(e) => updateCategory(i, { basis: e.target.value })}>
                          {BASES.map((b) => (
                            <option key={b} value={b}>{b}</option>
                          ))}
                        </Select>
                      </td>
                      <td className="py-1 pr-2">
                        <Input className="h-9 w-28" type="number" min="0" value={r.rate}
                          onChange={(e) => updateCategory(i, { rate: e.target.value })} disabled={r.basis === 'pp35' || r.basis === 'leave_credit'} />
                      </td>
                      <td className="py-1 pr-2">
                        <input type="checkbox" checked={r.taxable} onChange={(e) => updateCategory(i, { taxable: e.target.checked })} />
                      </td>
                      <td className="py-1 pr-2">
                        <Input className="h-9 w-36" value={r.label} onChange={(e) => updateCategory(i, { label: e.target.value })} />
                      </td>
                      <td className="py-1">
                        <Button type="button" variant="ghost" size="sm" onClick={() => removeCategory(i)}>Hapus</Button>
                      </td>
                    </tr>
                  ))}
                  {form.categories.length === 0 && (
                    <tr><td colSpan={6} className="text-muted-foreground py-2">Belum ada kategori.</td></tr>
                  )}
                </tbody>
              </table>
            </div>
            <p className="text-muted-foreground text-xs">
              Basis: pp35 (upah/pembagi × unit PP35), per_minute / per_hour (menit/jam bersih × tarif), per_day (jumlah hari × tarif), leave_credit (tanpa uang).
            </p>
          </div>
        </CardContent>
      </Card>

      {/* Deductions */}
      <Card>
        <CardHeader>
          <CardTitle>Potongan Absensi</CardTitle>
          <CardDescription>Potong gaji dari ALPA dan keterlambatan.</CardDescription>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2">
          <Check label="Potong gaji untuk hari ALPA" checked={form.deductAlpa} onChange={(v) => set('deductAlpa', v)} />
          <Check label="Potong gaji untuk keterlambatan" checked={form.deductLate} onChange={(v) => set('deductLate', v)} />
          <Field label="Potongan per hari ALPA (Rp)" hint="Kosong = tarif harian pro-rata.">
            <Input type="number" min="0" value={form.alpaPerDay} onChange={(e) => set('alpaPerDay', e.target.value)} />
          </Field>
          <Field label="Potongan per menit telat (Rp)" hint="Kosong = diturunkan dari tarif harian.">
            <Input type="number" min="0" value={form.latePerMinute} onChange={(e) => set('latePerMinute', e.target.value)} />
          </Field>
          <Field label="Menit kerja per hari" hint="Untuk menurunkan tarif potong telat.">
            <Input type="number" min="1" value={form.minutesPerWorkday} onChange={(e) => set('minutesPerWorkday', e.target.value)} />
          </Field>
          <Field label="Status dihitung ALPA" hint="Dipisah koma (mis. absent, alpa).">
            <Input value={form.alpaStatuses} onChange={(e) => set('alpaStatuses', e.target.value)} />
          </Field>
        </CardContent>
      </Card>

      {/* Employee */}
      <Card>
        <CardHeader>
          <CardTitle>Karyawan</CardTitle>
          <CardDescription>Kosakata status kepegawaian.</CardDescription>
        </CardHeader>
        <CardContent>
          <Field label="Status kepegawaian yang diizinkan" hint="Dipisah koma (mis. pkwtt, pkwt).">
            <Input value={form.employmentStatuses} onChange={(e) => set('employmentStatuses', e.target.value)} />
          </Field>
        </CardContent>
      </Card>

      <div className="flex justify-end">
        <Button type="submit" disabled={save.isPending}>
          {save.isPending ? 'Menyimpan…' : 'Simpan Perubahan'}
        </Button>
      </div>
    </form>
  )
}
