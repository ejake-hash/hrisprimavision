import { useEffect, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Plus, Shield, Trash2 } from 'lucide-react'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import {
  useCreateRole,
  useDeleteRole,
  usePermissionCatalog,
  useRolesFull,
  useUpdateRole,
  type Role,
} from './roles-api'

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

/** Friendly label for a known default role, else the raw name. */
function roleLabel(t: ReturnType<typeof useTranslation>['t'], name: string): string {
  const key = `role_label.${name}`
  const label = t(key)
  return label === key ? name : label
}

type EditState = { mode: 'new' } | { mode: 'edit'; role: Role } | null

function RoleEditor({ state, onClose }: { state: Exclude<EditState, null>; onClose: () => void }) {
  const { t } = useTranslation()
  const { data: catalog = [] } = usePermissionCatalog()
  const create = useCreateRole()
  const update = useUpdateRole()

  const isEdit = state.mode === 'edit'
  const readOnly = isEdit && state.role.protected
  const [name, setName] = useState(isEdit ? state.role.name : '')
  const [perms, setPerms] = useState<Set<string>>(new Set(isEdit ? state.role.permissions : []))

  useEffect(() => {
    setName(isEdit ? state.role.name : '')
    setPerms(new Set(isEdit ? state.role.permissions : []))
  }, [state, isEdit])

  const toggle = (name: string) =>
    setPerms((prev) => {
      const next = new Set(prev)
      if (next.has(name)) next.delete(name)
      else next.add(name)
      return next
    })
  const toggleGroup = (names: string[], on: boolean) =>
    setPerms((prev) => {
      const next = new Set(prev)
      names.forEach((n) => (on ? next.add(n) : next.delete(n)))
      return next
    })

  const pending = create.isPending || update.isPending
  const error = create.error ?? update.error
  const isError = create.isError || update.isError

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    if (readOnly) return
    const permissions = [...perms]
    if (isEdit) {
      update.mutate({ id: state.role.id, permissions }, { onSuccess: onClose })
    } else {
      if (!name.trim()) return
      create.mutate({ name: name.trim(), permissions }, { onSuccess: onClose })
    }
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">
          {isEdit ? roleLabel(t, state.role.name) : t('roles.new')}
        </CardTitle>
      </CardHeader>
      <CardContent>
        <form className="space-y-5" onSubmit={submit}>
          {!isEdit && (
            <div className="space-y-1">
              <Label htmlFor="role-name">{t('roles.name')}</Label>
              <Input id="role-name" value={name} onChange={(e) => setName(e.target.value)} placeholder={t('roles.name_ph')} required />
              <p className="text-muted-foreground text-xs">{t('roles.name_hint')}</p>
            </div>
          )}

          {readOnly && <p className="text-warning text-sm">{t('roles.readonly_note')}</p>}

          <div className="space-y-4">
            <Label>{t('roles.permissions')}</Label>
            {catalog.map((group) => {
              const names = group.items.map((i) => i.name)
              const allOn = names.every((n) => perms.has(n))
              return (
                <div key={group.key} className="rounded-lg border p-3">
                  <div className="mb-2 flex items-center justify-between">
                    <span className="text-sm font-semibold">{group.label}</span>
                    {!readOnly && (
                      <button type="button" className="text-primary text-xs" onClick={() => toggleGroup(names, !allOn)}>
                        {t('roles.group_all')}
                      </button>
                    )}
                  </div>
                  <div className="grid gap-2 sm:grid-cols-2">
                    {group.items.map((item) => (
                      <label key={item.name} className="flex items-start gap-2 text-sm">
                        <input
                          type="checkbox"
                          className="mt-0.5"
                          checked={perms.has(item.name)}
                          disabled={readOnly}
                          onChange={() => toggle(item.name)}
                        />
                        <span className={perms.has(item.name) ? '' : 'text-muted-foreground'}>{item.label}</span>
                      </label>
                    ))}
                  </div>
                </div>
              )
            })}
          </div>

          <div className="flex items-center gap-3">
            {!readOnly && (
              <Button type="submit" disabled={pending}>{isEdit ? t('roles.save') : t('roles.create')}</Button>
            )}
            <Button type="button" variant="ghost" onClick={onClose}>{t('common.back')}</Button>
            {isError && <span className="text-destructive text-sm">{apiError(error, t('roles.save_error'))}</span>}
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

export function RolesPage() {
  const { t } = useTranslation()
  const { data: roles = [] } = useRolesFull()
  const del = useDeleteRole()
  const [edit, setEdit] = useState<EditState>(null)

  const sorted = useMemo(() => [...roles].sort((a, b) => a.name.localeCompare(b.name)), [roles])

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">{t('roles.title')}</h1>
          <p className="text-muted-foreground text-sm">{t('roles.subtitle')}</p>
        </div>
        <Button onClick={() => setEdit({ mode: 'new' })}>
          <Plus className="h-4 w-4" /> {t('roles.new')}
        </Button>
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader><CardTitle className="text-base">{t('roles.list')}</CardTitle></CardHeader>
          <CardContent className="space-y-2">
            {sorted.map((role) => (
              <div
                key={role.id}
                className={`hover:bg-secondary/60 flex items-center gap-3 rounded-lg border p-3 ${edit && edit.mode === 'edit' && edit.role.id === role.id ? 'bg-accent' : ''}`}
              >
                <Shield className="text-primary h-4 w-4 flex-none" />
                <button className="min-w-0 flex-1 text-left" onClick={() => setEdit({ mode: 'edit', role })}>
                  <div className="flex items-center gap-2">
                    <span className="truncate font-medium">{roleLabel(t, role.name)}</span>
                    {role.protected && <Badge variant="neutral">{t('roles.protected')}</Badge>}
                  </div>
                  <div className="text-muted-foreground text-xs">
                    {t('roles.perm_count', { count: role.permissions.length })} · {t('roles.assigned', { count: role.assigned_count })}
                  </div>
                </button>
                <Button
                  variant="ghost"
                  size="icon"
                  aria-label={t('roles.delete')}
                  disabled={role.protected || role.assigned_count > 0 || del.isPending}
                  onClick={() => {
                    if (confirm(t('roles.confirm_delete'))) del.mutate(role.id)
                  }}
                >
                  <Trash2 className="h-4 w-4" />
                </Button>
              </div>
            ))}
          </CardContent>
        </Card>

        {edit ? (
          <RoleEditor state={edit} onClose={() => setEdit(null)} />
        ) : (
          <Card><CardContent className="text-muted-foreground pt-6 text-sm">{t('roles.select_hint')}</CardContent></Card>
        )}
      </div>
    </div>
  )
}
