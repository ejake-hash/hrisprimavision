import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Badge } from '@/components/ui/badge'
import { useCan } from '@/lib/can'
import { useAuthStore } from '@/stores/auth'
import { useRefreshProfile } from '@/features/auth/api'
import { useAllEmployees } from './api'
import type { Employee } from './types'
import {
  useCreateUserAccount,
  useDeleteUserAccount,
  useResetUserPassword,
  useRoles,
  useSyncUserRoles,
  useUpdateUserAccount,
  useUserAccounts,
  type AccountStatus,
  type RoleInfo,
  type UserAccount,
} from './accounts-api'

const STATUS_VARIANT: Record<string, 'success' | 'warning' | 'neutral'> = {
  active: 'success',
  invited: 'warning',
  disabled: 'neutral',
}

const STATUSES: AccountStatus[] = ['active', 'invited', 'disabled']

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

function generatePassword(): string {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'
  let out = ''
  for (let i = 0; i < 12; i++) out += chars[Math.floor(Math.random() * chars.length)]
  return out
}

function StatusBadge({ status }: { status: string }) {
  const { t } = useTranslation()
  return <Badge variant={STATUS_VARIANT[status] ?? 'neutral'}>{t(`accounts.${status}`)}</Badge>
}

function RolePicker({
  roles,
  selected,
  onToggle,
  disabled,
}: {
  roles: RoleInfo[]
  selected: string[]
  onToggle: (role: string) => void
  disabled: boolean
}) {
  const { t } = useTranslation()
  return (
    <div className="grid gap-2 sm:grid-cols-2">
      {roles.map((role) => (
        <label key={role.name} className="flex items-start gap-2 rounded-md border p-2 text-sm">
          <input
            type="checkbox"
            className="mt-1"
            checked={selected.includes(role.name)}
            onChange={() => onToggle(role.name)}
            disabled={disabled}
          />
          <span className="min-w-0">
            <span className="font-medium">{role.name}</span>
            <span className="text-muted-foreground block truncate text-xs">
              {role.permissions.length} {t('accounts.access')}: {role.permissions.slice(0, 6).join(', ')}
              {role.permissions.length > 6 ? '…' : ''}
            </span>
          </span>
        </label>
      ))}
    </div>
  )
}

/** Searchable, typeahead employee picker (native <select> can't be searched). */
function EmployeeCombobox({
  employees,
  value,
  onChange,
  emptyText,
}: {
  employees: Employee[]
  value: string
  onChange: (id: string) => void
  emptyText: string
}) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const wrapRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    function onDocClick(e: MouseEvent) {
      if (wrapRef.current && !wrapRef.current.contains(e.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', onDocClick)
    return () => document.removeEventListener('mousedown', onDocClick)
  }, [])

  const selected = employees.find((e) => String(e.id) === value) ?? null
  const label = selected ? `${selected.employee_number} — ${selected.full_name}` : ''
  const q = query.trim().toLowerCase()
  const filtered = q
    ? employees.filter(
        (e) => e.full_name.toLowerCase().includes(q) || e.employee_number.toLowerCase().includes(q),
      )
    : employees

  return (
    <div ref={wrapRef} className="relative">
      <Input
        value={open ? query : label}
        placeholder={t('accounts.search_employee')}
        onFocus={() => {
          setOpen(true)
          setQuery('')
        }}
        onChange={(e) => {
          setQuery(e.target.value)
          setOpen(true)
        }}
      />
      {open && (
        <div className="bg-popover absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-md border shadow-md">
          {value && (
            <button
              type="button"
              className="text-muted-foreground hover:bg-muted block w-full border-b px-3 py-2 text-left text-sm"
              onClick={() => {
                onChange('')
                setQuery('')
                setOpen(false)
              }}
            >
              {t('accounts.select_employee')}
            </button>
          )}
          {filtered.length === 0 ? (
            <div className="text-muted-foreground px-3 py-2 text-sm">{emptyText}</div>
          ) : (
            filtered.map((e) => (
              <button
                type="button"
                key={e.id}
                className="hover:bg-muted block w-full px-3 py-2 text-left text-sm"
                onClick={() => {
                  onChange(String(e.id))
                  setOpen(false)
                }}
              >
                <span className="text-muted-foreground">{e.employee_number}</span> — {e.full_name}
              </button>
            ))
          )}
        </div>
      )}
    </div>
  )
}

function StatTile({ label, value, tone }: { label: string; value: number; tone?: 'success' | 'warning' }) {
  const toneClass =
    tone === 'success' ? 'text-success' : tone === 'warning' ? 'text-warning' : 'text-foreground'
  return (
    <div className="rounded-lg border p-4">
      <div className={`text-2xl font-bold ${toneClass}`}>{value}</div>
      <div className="text-muted-foreground text-sm">{label}</div>
    </div>
  )
}

function AccountSummarySection({
  total,
  withAccount,
  withoutAccount,
  onCreateFor,
}: {
  total: number
  withAccount: number
  withoutAccount: Employee[]
  onCreateFor: (id: number) => void
}) {
  const { t } = useTranslation()
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('accounts.summary_title')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="grid gap-3 sm:grid-cols-3">
          <StatTile label={t('accounts.summary_total')} value={total} />
          <StatTile label={t('accounts.summary_with_account')} value={withAccount} tone="success" />
          <StatTile label={t('accounts.summary_without_account')} value={withoutAccount.length} tone="warning" />
        </div>
        {withoutAccount.length > 0 && (
          <div>
            <p className="text-muted-foreground mb-2 text-sm font-medium">
              {t('accounts.summary_without_account')}
            </p>
            <div className="max-h-64 divide-y overflow-auto rounded-md border">
              {withoutAccount.map((e) => (
                <div key={e.id} className="flex items-center justify-between gap-2 px-3 py-2 text-sm">
                  <span className="min-w-0 truncate">
                    <span className="text-muted-foreground">{e.employee_number}</span> — {e.full_name}
                  </span>
                  <Button variant="outline" size="sm" onClick={() => onCreateFor(e.id)}>
                    {t('accounts.create')}
                  </Button>
                </div>
              ))}
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  )
}

function CreateAccountSection({
  roles,
  canManageRoles,
  employees,
  prefill,
}: {
  roles: RoleInfo[]
  canManageRoles: boolean
  employees: Employee[]
  prefill: { id: number; nonce: number } | null
}) {
  const { t } = useTranslation()
  const create = useCreateUserAccount()

  const empty = {
    employee_id: '',
    name: '',
    email: '',
    phone: '',
    password: '',
    status: 'active' as AccountStatus,
    roles: [] as string[],
  }
  const [form, setForm] = useState(empty)

  const pickEmployee = (id: string) => {
    const emp = employees.find((e) => String(e.id) === id)
    setForm((f) => ({
      ...f,
      employee_id: id,
      name: emp?.full_name ?? f.name,
      email: emp?.email ?? f.email,
    }))
  }

  // Prefill when the summary "Buat Akun" quick action fires.
  useEffect(() => {
    if (prefill) pickEmployee(String(prefill.id))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [prefill?.nonce])

  const toggleRole = (role: string) =>
    setForm((f) => ({
      ...f,
      roles: f.roles.includes(role) ? f.roles.filter((r) => r !== role) : [...f.roles, role],
    }))

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    create.mutate(
      {
        name: form.name,
        email: form.email,
        password: form.password,
        password_confirmation: form.password,
        phone: form.phone || null,
        employee_id: form.employee_id ? Number(form.employee_id) : null,
        status: form.status,
        roles: canManageRoles ? form.roles : undefined,
      },
      { onSuccess: () => setForm(empty) },
    )
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('accounts.create_title')}</CardTitle>
      </CardHeader>
      <CardContent>
        <form className="space-y-5" onSubmit={submit}>
          <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div className="space-y-1.5">
              <Label htmlFor="employee">{t('accounts.link_employee')}</Label>
              <EmployeeCombobox
                employees={employees}
                value={form.employee_id}
                onChange={pickEmployee}
                emptyText={
                  employees.length === 0 ? t('accounts.all_have_accounts') : t('accounts.no_employee_match')
                }
              />
              {employees.length > 0 && (
                <p className="text-muted-foreground text-xs">
                  {t('accounts.without_account_hint', { count: employees.length })}
                </p>
              )}
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="name">{t('accounts.name')}</Label>
              <Input
                id="name"
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                required
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="email">{t('accounts.email')}</Label>
              <Input
                id="email"
                type="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                required
              />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="phone">{t('accounts.phone')}</Label>
              <Input
                id="phone"
                value={form.phone}
                onChange={(e) => setForm({ ...form, phone: e.target.value })}
              />
            </div>
          </div>

          <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div className="space-y-1.5 sm:col-span-2 lg:col-span-3">
              <Label htmlFor="password">{t('accounts.password')}</Label>
              <div className="flex gap-2">
                <Input
                  id="password"
                  className="max-w-sm"
                  value={form.password}
                  onChange={(e) => setForm({ ...form, password: e.target.value })}
                  required
                />
                <Button type="button" variant="outline" onClick={() => setForm({ ...form, password: generatePassword() })}>
                  {t('accounts.generate')}
                </Button>
              </div>
              <p className="text-muted-foreground text-xs">{t('accounts.password_hint')}</p>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="status">{t('accounts.status')}</Label>
              <Select
                id="status"
                value={form.status}
                onChange={(e) => setForm({ ...form, status: e.target.value as AccountStatus })}
              >
                {STATUSES.map((s) => (
                  <option key={s} value={s}>
                    {t(`accounts.${s}`)}
                  </option>
                ))}
              </Select>
            </div>
          </div>

          {canManageRoles && (
            <div className="space-y-1">
              <Label>{t('accounts.roles')}</Label>
              <RolePicker roles={roles} selected={form.roles} onToggle={toggleRole} disabled={false} />
            </div>
          )}

          <div className="flex items-center gap-3">
            <Button type="submit" disabled={create.isPending}>
              {t('accounts.create')}
            </Button>
            {create.isError && <span className="text-destructive text-sm">{apiError(create.error, t('accounts.create_error'))}</span>}
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

function ManageAccountPanel({
  account,
  roles,
  canManageRoles,
  onClose,
}: {
  account: UserAccount
  roles: RoleInfo[]
  canManageRoles: boolean
  onClose: () => void
}) {
  const { t } = useTranslation()
  const currentUserId = useAuthStore((s) => s.user?.id)
  const syncRoles = useSyncUserRoles()
  const update = useUpdateUserAccount()
  const reset = useResetUserPassword()
  const del = useDeleteUserAccount()
  const refreshProfile = useRefreshProfile()

  const [selectedRoles, setSelectedRoles] = useState<string[]>(account.roles)
  const [status, setStatus] = useState<AccountStatus>(account.status)
  const [password, setPassword] = useState('')

  const toggleRole = (role: string) =>
    setSelectedRoles((prev) => (prev.includes(role) ? prev.filter((r) => r !== role) : [...prev, role]))

  const saveRoles = () =>
    syncRoles.mutate(
      { id: account.id, roles: selectedRoles },
      { onSuccess: () => account.id === currentUserId && refreshProfile.mutate() },
    )

  const saveStatus = () => update.mutate({ id: account.id, status })

  const doReset = () =>
    reset.mutate(
      { id: account.id, password, password_confirmation: password },
      { onSuccess: () => setPassword('') },
    )

  const doDelete = () => {
    if (window.confirm(t('accounts.delete_confirm'))) {
      del.mutate(account.id, { onSuccess: onClose })
    }
  }

  return (
    <Card>
      <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <CardTitle className="text-base">
          {t('accounts.manage_title')}: {account.name} <span className="text-muted-foreground">({account.email})</span>
        </CardTitle>
        <Button variant="ghost" size="sm" onClick={onClose}>
          {t('accounts.close')}
        </Button>
      </CardHeader>
      <CardContent className="space-y-6">
        <div className="space-y-2">
          <Label>{t('accounts.roles')}</Label>
          {!canManageRoles && <p className="text-muted-foreground text-xs">{t('accounts.role_note')}</p>}
          <RolePicker roles={roles} selected={selectedRoles} onToggle={toggleRole} disabled={!canManageRoles} />
          {canManageRoles && (
            <Button size="sm" onClick={saveRoles} disabled={syncRoles.isPending}>
              {t('accounts.save_roles')}
            </Button>
          )}
        </div>

        <div className="flex flex-wrap items-end gap-3">
          <div className="space-y-1">
            <Label htmlFor="mng-status">{t('accounts.status')}</Label>
            <Select
              id="mng-status"
              className="sm:w-auto"
              value={status}
              onChange={(e) => setStatus(e.target.value as AccountStatus)}
            >
              {STATUSES.map((s) => (
                <option key={s} value={s}>
                  {t(`accounts.${s}`)}
                </option>
              ))}
            </Select>
          </div>
          <Button size="sm" variant="outline" onClick={saveStatus} disabled={update.isPending}>
            {t('accounts.save_status')}
          </Button>
        </div>

        <div className="space-y-1">
          <Label htmlFor="mng-pwd">{t('accounts.new_password')}</Label>
          <div className="flex flex-wrap items-center gap-2">
            <Input
              id="mng-pwd"
              className="w-full sm:w-56"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder={t('accounts.password_hint')}
            />
            <Button type="button" variant="outline" size="sm" onClick={() => setPassword(generatePassword())}>
              {t('accounts.generate')}
            </Button>
            <Button size="sm" onClick={doReset} disabled={reset.isPending || password.length < 8}>
              {t('accounts.reset_password')}
            </Button>
            {reset.isSuccess && <span className="text-sm font-medium text-green-700">{t('accounts.reset_done')}</span>}
            {reset.isError && <span className="text-destructive text-sm">{apiError(reset.error, t('accounts.create_error'))}</span>}
          </div>
        </div>

        <div className="border-t pt-4">
          <Button variant="destructive" size="sm" onClick={doDelete} disabled={del.isPending || account.id === currentUserId}>
            {t('accounts.delete')}
          </Button>
        </div>
      </CardContent>
    </Card>
  )
}

function AccountsListSection({
  accounts,
  isLoading,
  onManage,
}: {
  accounts: UserAccount[]
  isLoading: boolean
  onManage: (id: number) => void
}) {
  const { t } = useTranslation()
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('accounts.list_title')}</CardTitle>
      </CardHeader>
      <CardContent>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('accounts.name')}</TableHead>
                <TableHead>{t('accounts.email')}</TableHead>
                <TableHead>{t('accounts.employee')}</TableHead>
                <TableHead>{t('accounts.role')}</TableHead>
                <TableHead>{t('accounts.status')}</TableHead>
                <TableHead className="text-right">{t('accounts.actions')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {isLoading ? (
                <TableRow>
                  <TableCell colSpan={6} className="text-muted-foreground">
                    {t('common.loading')}
                  </TableCell>
                </TableRow>
              ) : accounts.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={6} className="text-muted-foreground">
                    {t('accounts.no_accounts')}
                  </TableCell>
                </TableRow>
              ) : (
                accounts.map((a) => (
                  <TableRow key={a.id}>
                    <TableCell className="font-medium">{a.name}</TableCell>
                    <TableCell>{a.email}</TableCell>
                    <TableCell>{a.employee ? `${a.employee.employee_number} — ${a.employee.full_name}` : '—'}</TableCell>
                    <TableCell>{a.roles.length ? a.roles.join(', ') : '—'}</TableCell>
                    <TableCell>
                      <StatusBadge status={a.status} />
                    </TableCell>
                    <TableCell className="text-right">
                      <Button variant="ghost" size="sm" onClick={() => onManage(a.id)}>
                        {t('accounts.manage')}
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

export function EmployeeAccountsPage() {
  const { t } = useTranslation()
  const { data: accounts = [], isLoading } = useUserAccounts()
  const { data: roles = [] } = useRoles()
  const { data: employees = [] } = useAllEmployees()
  const canManageRoles = useCan('role.manage')
  const [selectedId, setSelectedId] = useState<number | null>(null)
  const [prefill, setPrefill] = useState<{ id: number; nonce: number } | null>(null)
  const selected = accounts.find((a) => a.id === selectedId) ?? null

  const linkedEmployeeIds = new Set(accounts.map((a) => a.employee?.id).filter(Boolean) as number[])
  const withoutAccount = employees.filter((e) => !linkedEmployeeIds.has(e.id))

  const createFor = (id: number) => {
    setPrefill((p) => ({ id, nonce: (p?.nonce ?? 0) + 1 }))
    document.getElementById('create-account-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('accounts.title')}</h1>
        <p className="text-muted-foreground text-sm">{t('accounts.subtitle')}</p>
      </div>
      <AccountSummarySection
        total={employees.length}
        withAccount={linkedEmployeeIds.size}
        withoutAccount={withoutAccount}
        onCreateFor={createFor}
      />
      <div id="create-account-card">
        <CreateAccountSection
          roles={roles}
          canManageRoles={canManageRoles}
          employees={withoutAccount}
          prefill={prefill}
        />
      </div>
      <AccountsListSection accounts={accounts} isLoading={isLoading} onManage={setSelectedId} />
      {selected && (
        <ManageAccountPanel
          key={selected.id}
          account={selected}
          roles={roles}
          canManageRoles={canManageRoles}
          onClose={() => setSelectedId(null)}
        />
      )}
    </div>
  )
}
