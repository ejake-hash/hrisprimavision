import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Badge } from '@/components/ui/badge'
import { useCan } from '@/lib/can'
import {
  useCreateCategory,
  useCreateItem,
  useCreateSupplier,
  useCreateWarehouse,
  useDeleteCategory,
  useDeleteItem,
  useDeleteSupplier,
  useDeleteWarehouse,
  useItemCategories,
  useItems,
  useSuppliers,
  useWarehouses,
} from './api'

function ActiveBadge({ active }: { active: boolean }) {
  const { t } = useTranslation()
  return <Badge variant={active ? 'success' : 'neutral'}>{t(active ? 'wh.active' : 'wh.inactive')}</Badge>
}

function WarehousesSection({ canManage }: { canManage: boolean }) {
  const { t } = useTranslation()
  const { data: rows = [] } = useWarehouses()
  const create = useCreateWarehouse()
  const remove = useDeleteWarehouse()
  const [form, setForm] = useState({ code: '', name: '', location: '' })

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('wh.warehouses')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {canManage && (
          <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
              e.preventDefault()
              create.mutate(
                { code: form.code, name: form.name, location: form.location || null },
                { onSuccess: () => setForm({ code: '', name: '', location: '' }) },
              )
            }}
          >
            <div className="space-y-1">
              <Label htmlFor="wh-code">{t('wh.code')}</Label>
              <Input id="wh-code" className="w-full sm:w-32" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="wh-name">{t('wh.name')}</Label>
              <Input id="wh-name" className="w-full sm:w-48" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="wh-loc">{t('wh.location')}</Label>
              <Input id="wh-loc" className="w-full sm:w-48" value={form.location} onChange={(e) => setForm({ ...form, location: e.target.value })} />
            </div>
            <Button type="submit" disabled={create.isPending}>{t('wh.add')}</Button>
          </form>
        )}
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.code')}</TableHead>
                <TableHead>{t('wh.name')}</TableHead>
                <TableHead>{t('wh.location')}</TableHead>
                <TableHead>{t('wh.status')}</TableHead>
                {canManage && <TableHead className="text-right">{t('wh.actions')}</TableHead>}
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={canManage ? 5 : 4} className="text-muted-foreground">{t('wh.empty')}</TableCell>
                </TableRow>
              ) : (
                rows.map((w) => (
                  <TableRow key={w.id}>
                    <TableCell className="font-medium">{w.code}</TableCell>
                    <TableCell>{w.name}</TableCell>
                    <TableCell>{w.location ?? '—'}</TableCell>
                    <TableCell><ActiveBadge active={w.is_active} /></TableCell>
                    {canManage && (
                      <TableCell className="text-right">
                        <Button variant="ghost" size="sm" onClick={() => remove.mutate(w.id)}>{t('wh.delete')}</Button>
                      </TableCell>
                    )}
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

function CategoriesSection({ canManage }: { canManage: boolean }) {
  const { t } = useTranslation()
  const { data: rows = [] } = useItemCategories()
  const create = useCreateCategory()
  const remove = useDeleteCategory()
  const [form, setForm] = useState({ code: '', name: '' })

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('wh.categories')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {canManage && (
          <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
              e.preventDefault()
              create.mutate(form, { onSuccess: () => setForm({ code: '', name: '' }) })
            }}
          >
            <div className="space-y-1">
              <Label htmlFor="cat-code">{t('wh.code')}</Label>
              <Input id="cat-code" className="w-full sm:w-32" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="cat-name">{t('wh.name')}</Label>
              <Input id="cat-name" className="w-full sm:w-56" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
            </div>
            <Button type="submit" disabled={create.isPending}>{t('wh.add')}</Button>
          </form>
        )}
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.code')}</TableHead>
                <TableHead>{t('wh.name')}</TableHead>
                {canManage && <TableHead className="text-right">{t('wh.actions')}</TableHead>}
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={canManage ? 3 : 2} className="text-muted-foreground">{t('wh.empty')}</TableCell>
                </TableRow>
              ) : (
                rows.map((c) => (
                  <TableRow key={c.id}>
                    <TableCell className="font-medium">{c.code}</TableCell>
                    <TableCell>{c.name}</TableCell>
                    {canManage && (
                      <TableCell className="text-right">
                        <Button variant="ghost" size="sm" onClick={() => remove.mutate(c.id)}>{t('wh.delete')}</Button>
                      </TableCell>
                    )}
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

function ItemsSection({ canManage }: { canManage: boolean }) {
  const { t } = useTranslation()
  const { data: rows = [] } = useItems()
  const { data: categories = [] } = useItemCategories()
  const create = useCreateItem()
  const remove = useDeleteItem()
  const empty = { code: '', name: '', unit: 'pcs', min_stock: 0, type: 'consumable' as 'consumable' | 'asset', item_category_id: '' }
  const [form, setForm] = useState(empty)

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('wh.items')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {canManage && (
          <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
              e.preventDefault()
              create.mutate(
                {
                  code: form.code,
                  name: form.name,
                  unit: form.unit,
                  min_stock: form.min_stock,
                  type: form.type,
                  item_category_id: form.item_category_id ? Number(form.item_category_id) : null,
                },
                { onSuccess: () => setForm(empty) },
              )
            }}
          >
            <div className="space-y-1">
              <Label htmlFor="it-code">{t('wh.code')}</Label>
              <Input id="it-code" className="w-full sm:w-28" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="it-name">{t('wh.name')}</Label>
              <Input id="it-name" className="w-full sm:w-48" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="it-cat">{t('wh.category')}</Label>
              <Select id="it-cat" className="w-full sm:w-40" value={form.item_category_id} onChange={(e) => setForm({ ...form, item_category_id: e.target.value })}>
                <option value="">{t('wh.no_category')}</option>
                {categories.map((c) => (
                  <option key={c.id} value={c.id}>{c.name}</option>
                ))}
              </Select>
            </div>
            <div className="space-y-1">
              <Label htmlFor="it-unit">{t('wh.unit')}</Label>
              <Input id="it-unit" className="w-full sm:w-24" value={form.unit} onChange={(e) => setForm({ ...form, unit: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="it-min">{t('wh.min_stock')}</Label>
              <Input id="it-min" type="number" className="w-full sm:w-28" value={form.min_stock || ''} onChange={(e) => setForm({ ...form, min_stock: Number(e.target.value) })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="it-type">{t('wh.type')}</Label>
              <Select id="it-type" className="w-full sm:w-36" value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value as 'consumable' | 'asset' })}>
                <option value="consumable">{t('wh.consumable')}</option>
                <option value="asset">{t('wh.asset')}</option>
              </Select>
            </div>
            <Button type="submit" disabled={create.isPending}>{t('wh.add')}</Button>
          </form>
        )}
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.code')}</TableHead>
                <TableHead>{t('wh.name')}</TableHead>
                <TableHead>{t('wh.category')}</TableHead>
                <TableHead>{t('wh.unit')}</TableHead>
                <TableHead className="text-right">{t('wh.min_stock')}</TableHead>
                <TableHead>{t('wh.type')}</TableHead>
                {canManage && <TableHead className="text-right">{t('wh.actions')}</TableHead>}
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={canManage ? 7 : 6} className="text-muted-foreground">{t('wh.empty')}</TableCell>
                </TableRow>
              ) : (
                rows.map((it) => (
                  <TableRow key={it.id}>
                    <TableCell className="font-medium">{it.code}</TableCell>
                    <TableCell>{it.name}</TableCell>
                    <TableCell>{it.category?.name ?? '—'}</TableCell>
                    <TableCell>{it.unit}</TableCell>
                    <TableCell className="text-right">{Number(it.min_stock)}</TableCell>
                    <TableCell><Badge variant={it.type === 'asset' ? 'info' : 'neutral'}>{t(`wh.${it.type}`)}</Badge></TableCell>
                    {canManage && (
                      <TableCell className="text-right">
                        <Button variant="ghost" size="sm" onClick={() => remove.mutate(it.id)}>{t('wh.delete')}</Button>
                      </TableCell>
                    )}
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

function SuppliersSection({ canManage }: { canManage: boolean }) {
  const { t } = useTranslation()
  const { data: rows = [] } = useSuppliers()
  const create = useCreateSupplier()
  const remove = useDeleteSupplier()
  const empty = { code: '', name: '', contact: '', phone: '' }
  const [form, setForm] = useState(empty)

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('wh.suppliers')}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {canManage && (
          <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
              e.preventDefault()
              create.mutate(
                { code: form.code, name: form.name, contact: form.contact || null, phone: form.phone || null },
                { onSuccess: () => setForm(empty) },
              )
            }}
          >
            <div className="space-y-1">
              <Label htmlFor="sup-code">{t('wh.code')}</Label>
              <Input id="sup-code" className="w-full sm:w-28" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="sup-name">{t('wh.name')}</Label>
              <Input id="sup-name" className="w-full sm:w-48" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="sup-contact">{t('wh.contact')}</Label>
              <Input id="sup-contact" className="w-full sm:w-40" value={form.contact} onChange={(e) => setForm({ ...form, contact: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="sup-phone">{t('wh.phone')}</Label>
              <Input id="sup-phone" className="w-full sm:w-36" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            </div>
            <Button type="submit" disabled={create.isPending}>{t('wh.add')}</Button>
          </form>
        )}
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.code')}</TableHead>
                <TableHead>{t('wh.name')}</TableHead>
                <TableHead>{t('wh.contact')}</TableHead>
                <TableHead>{t('wh.phone')}</TableHead>
                {canManage && <TableHead className="text-right">{t('wh.actions')}</TableHead>}
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={canManage ? 5 : 4} className="text-muted-foreground">{t('wh.empty')}</TableCell>
                </TableRow>
              ) : (
                rows.map((s) => (
                  <TableRow key={s.id}>
                    <TableCell className="font-medium">{s.code}</TableCell>
                    <TableCell>{s.name}</TableCell>
                    <TableCell>{s.contact ?? '—'}</TableCell>
                    <TableCell>{s.phone ?? '—'}</TableCell>
                    {canManage && (
                      <TableCell className="text-right">
                        <Button variant="ghost" size="sm" onClick={() => remove.mutate(s.id)}>{t('wh.delete')}</Button>
                      </TableCell>
                    )}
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

export function WarehouseMasterPage() {
  const { t } = useTranslation()
  const canManage = useCan('warehouse.manage')
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('wh.title')}</h1>
        <p className="text-muted-foreground text-sm">{t('wh.subtitle')}</p>
      </div>
      <WarehousesSection canManage={canManage} />
      <CategoriesSection canManage={canManage} />
      <ItemsSection canManage={canManage} />
      <SuppliersSection canManage={canManage} />
    </div>
  )
}
