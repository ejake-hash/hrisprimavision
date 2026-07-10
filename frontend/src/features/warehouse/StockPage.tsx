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
import { useItems, useWarehouses } from './api'
import {
  useOpname,
  useStockLevels,
  useStockMovements,
  useStoreMovement,
  useTransferStock,
  type MovementType,
} from './stock-api'

const MOVE_VARIANT: Record<MovementType, 'success' | 'destructive' | 'info' | 'warning'> = {
  in: 'success',
  out: 'destructive',
  transfer: 'info',
  adjust: 'warning',
}

type Mode = 'in' | 'out' | 'transfer' | 'opname'

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

function MovementForm() {
  const { t } = useTranslation()
  const { data: items = [] } = useItems()
  const { data: warehouses = [] } = useWarehouses()
  const store = useStoreMovement()
  const transfer = useTransferStock()
  const opname = useOpname()

  const [mode, setMode] = useState<Mode>('in')
  const [f, setF] = useState({ item_id: '', warehouse_id: '', to_warehouse_id: '', quantity: 0, note: '' })
  const reset = () => setF({ item_id: '', warehouse_id: '', to_warehouse_id: '', quantity: 0, note: '' })
  const pending = store.isPending || transfer.isPending || opname.isPending
  const err = store.error ?? transfer.error ?? opname.error
  const isError = store.isError || transfer.isError || opname.isError

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    const item_id = Number(f.item_id)
    const warehouse_id = Number(f.warehouse_id)
    if (!item_id || !warehouse_id) return
    const note = f.note || null
    if (mode === 'in' || mode === 'out') {
      store.mutate({ item_id, warehouse_id, type: mode, quantity: f.quantity, note }, { onSuccess: reset })
    } else if (mode === 'transfer') {
      transfer.mutate(
        { item_id, from_warehouse_id: warehouse_id, to_warehouse_id: Number(f.to_warehouse_id), quantity: f.quantity, note },
        { onSuccess: reset },
      )
    } else {
      opname.mutate({ item_id, warehouse_id, counted_quantity: f.quantity, note }, { onSuccess: reset })
    }
  }

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('wh.record_movement')}</CardTitle></CardHeader>
      <CardContent>
        <form className="flex flex-wrap items-end gap-3" onSubmit={submit}>
          <div className="space-y-1">
            <Label htmlFor="mv-mode">{t('wh.mode')}</Label>
            <Select id="mv-mode" className="w-full sm:w-36" value={mode} onChange={(e) => setMode(e.target.value as Mode)}>
              <option value="in">{t('wh.mode_in')}</option>
              <option value="out">{t('wh.mode_out')}</option>
              <option value="transfer">{t('wh.mode_transfer')}</option>
              <option value="opname">{t('wh.mode_opname')}</option>
            </Select>
          </div>
          <div className="space-y-1">
            <Label htmlFor="mv-item">{t('wh.items')}</Label>
            <Select id="mv-item" className="w-full sm:w-48" value={f.item_id} onChange={(e) => setF({ ...f, item_id: e.target.value })} required>
              <option value="">—</option>
              {items.map((it) => (
                <option key={it.id} value={it.id}>{it.code} — {it.name}</option>
              ))}
            </Select>
          </div>
          <div className="space-y-1">
            <Label htmlFor="mv-wh">{mode === 'transfer' ? t('wh.from_warehouse') : t('wh.warehouses')}</Label>
            <Select id="mv-wh" className="w-full sm:w-40" value={f.warehouse_id} onChange={(e) => setF({ ...f, warehouse_id: e.target.value })} required>
              <option value="">—</option>
              {warehouses.map((w) => (
                <option key={w.id} value={w.id}>{w.name}</option>
              ))}
            </Select>
          </div>
          {mode === 'transfer' && (
            <div className="space-y-1">
              <Label htmlFor="mv-to">{t('wh.to_warehouse')}</Label>
              <Select id="mv-to" className="w-full sm:w-40" value={f.to_warehouse_id} onChange={(e) => setF({ ...f, to_warehouse_id: e.target.value })} required>
                <option value="">—</option>
                {warehouses.map((w) => (
                  <option key={w.id} value={w.id}>{w.name}</option>
                ))}
              </Select>
            </div>
          )}
          <div className="space-y-1">
            <Label htmlFor="mv-qty">{mode === 'opname' ? t('wh.counted') : t('wh.quantity')}</Label>
            <Input id="mv-qty" type="number" step="any" className="w-full sm:w-28" value={f.quantity || ''} onChange={(e) => setF({ ...f, quantity: Number(e.target.value) })} required />
          </div>
          <div className="space-y-1">
            <Label htmlFor="mv-note">{t('wh.note')}</Label>
            <Input id="mv-note" className="w-full sm:w-40" value={f.note} onChange={(e) => setF({ ...f, note: e.target.value })} />
          </div>
          <Button type="submit" disabled={pending}>{t('wh.save')}</Button>
          {isError && <span className="text-destructive text-sm">{apiError(err, t('wh.move_error'))}</span>}
        </form>
      </CardContent>
    </Card>
  )
}

function StockLevelsSection() {
  const { t } = useTranslation()
  const { data: warehouses = [] } = useWarehouses()
  const [warehouseId, setWarehouseId] = useState<number | null>(null)
  const { data: rows = [] } = useStockLevels(warehouseId)

  return (
    <Card>
      <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <CardTitle className="text-base">{t('wh.current_stock')}</CardTitle>
        <Select className="w-full sm:w-48" value={warehouseId ?? ''} onChange={(e) => setWarehouseId(e.target.value ? Number(e.target.value) : null)}>
          <option value="">{t('wh.all_warehouses')}</option>
          {warehouses.map((w) => (
            <option key={w.id} value={w.id}>{w.name}</option>
          ))}
        </Select>
      </CardHeader>
      <CardContent>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.items')}</TableHead>
                <TableHead>{t('wh.warehouses')}</TableHead>
                <TableHead className="text-right">{t('wh.quantity')}</TableHead>
                <TableHead>{t('wh.unit')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('wh.empty')}</TableCell></TableRow>
              ) : (
                rows.map((s) => (
                  <TableRow key={s.id}>
                    <TableCell className="font-medium">{s.item ? `${s.item.code} — ${s.item.name}` : s.item_id}</TableCell>
                    <TableCell>{s.warehouse?.name ?? s.warehouse_id}</TableCell>
                    <TableCell className="text-right tabular-nums">{Number(s.quantity)}</TableCell>
                    <TableCell>{s.item?.unit ?? '—'}</TableCell>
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

function LedgerSection() {
  const { t } = useTranslation()
  const { data: warehouses = [] } = useWarehouses()
  const { data: items = [] } = useItems()
  const [itemId, setItemId] = useState<number | null>(null)
  const [warehouseId, setWarehouseId] = useState<number | null>(null)
  const { data: rows = [] } = useStockMovements(itemId, warehouseId)

  return (
    <Card>
      <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <CardTitle className="text-base">{t('wh.ledger')}</CardTitle>
        <div className="flex flex-wrap gap-2">
          <Select className="w-full sm:w-44" value={itemId ?? ''} onChange={(e) => setItemId(e.target.value ? Number(e.target.value) : null)}>
            <option value="">{t('wh.all_items')}</option>
            {items.map((it) => (
              <option key={it.id} value={it.id}>{it.code} — {it.name}</option>
            ))}
          </Select>
          <Select className="w-full sm:w-40" value={warehouseId ?? ''} onChange={(e) => setWarehouseId(e.target.value ? Number(e.target.value) : null)}>
            <option value="">{t('wh.all_warehouses')}</option>
            {warehouses.map((w) => (
              <option key={w.id} value={w.id}>{w.name}</option>
            ))}
          </Select>
        </div>
      </CardHeader>
      <CardContent>
        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.date')}</TableHead>
                <TableHead>{t('wh.items')}</TableHead>
                <TableHead>{t('wh.warehouses')}</TableHead>
                <TableHead>{t('wh.type')}</TableHead>
                <TableHead className="text-right">{t('wh.quantity')}</TableHead>
                <TableHead>{t('wh.note')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.length === 0 ? (
                <TableRow><TableCell colSpan={6} className="text-muted-foreground">{t('wh.empty')}</TableCell></TableRow>
              ) : (
                rows.map((m) => {
                  const qty = Number(m.quantity)
                  return (
                    <TableRow key={m.id}>
                      <TableCell className="whitespace-nowrap">{new Date(m.moved_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</TableCell>
                      <TableCell>{m.item ? `${m.item.code} — ${m.item.name}` : m.item_id}</TableCell>
                      <TableCell>{m.warehouse?.name ?? m.warehouse_id}</TableCell>
                      <TableCell><Badge variant={MOVE_VARIANT[m.type]}>{t(`wh.move_${m.type}`)}</Badge></TableCell>
                      <TableCell className={`text-right font-medium tabular-nums ${qty < 0 ? 'text-destructive' : 'text-success'}`}>
                        {qty > 0 ? '+' : ''}{qty}
                      </TableCell>
                      <TableCell className="text-muted-foreground">{m.note ?? '—'}</TableCell>
                    </TableRow>
                  )
                })
              )}
            </TableBody>
          </Table>
        </div>
      </CardContent>
    </Card>
  )
}

export function StockPage() {
  const { t } = useTranslation()
  const canManage = useCan('warehouse.manage')
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('wh.stock_title')}</h1>
        <p className="text-muted-foreground text-sm">{t('wh.stock_subtitle')}</p>
      </div>
      {canManage && <MovementForm />}
      <StockLevelsSection />
      <LedgerSection />
    </div>
  )
}
