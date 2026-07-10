import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Plus, Trash2 } from 'lucide-react'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Badge } from '@/components/ui/badge'
import { useCan } from '@/lib/can'
import { useItems, useSuppliers, useWarehouses } from './api'
import {
  useCreatePO,
  useDeletePO,
  usePOAction,
  usePurchaseOrder,
  usePurchaseOrders,
  useReceivePO,
  type POStatus,
  type PurchaseOrder,
} from './procurement-api'

const STATUS_VARIANT: Record<POStatus, 'neutral' | 'info' | 'success' | 'warning' | 'destructive'> = {
  draft: 'neutral',
  submitted: 'info',
  approved: 'success',
  partially_received: 'warning',
  received: 'success',
  rejected: 'destructive',
  cancelled: 'neutral',
}

const idr = (n: number) => n.toLocaleString('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
const fmtDate = (s?: string | null) =>
  s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

type DraftLine = { item_id: string; quantity: number; unit_price: number }
const emptyLine: DraftLine = { item_id: '', quantity: 1, unit_price: 0 }

function CreatePOForm() {
  const { t } = useTranslation()
  const { data: suppliers = [] } = useSuppliers()
  const { data: warehouses = [] } = useWarehouses()
  const { data: items = [] } = useItems()
  const create = useCreatePO()

  const [supplierId, setSupplierId] = useState('')
  const [warehouseId, setWarehouseId] = useState('')
  const [orderDate, setOrderDate] = useState(new Date().toISOString().slice(0, 10))
  const [expectedDate, setExpectedDate] = useState('')
  const [notes, setNotes] = useState('')
  const [lines, setLines] = useState<DraftLine[]>([{ ...emptyLine }])

  const total = lines.reduce((s, l) => s + (Number(l.quantity) || 0) * (Number(l.unit_price) || 0), 0)

  const setLine = (i: number, patch: Partial<DraftLine>) =>
    setLines((ls) => ls.map((l, idx) => (idx === i ? { ...l, ...patch } : l)))

  const reset = () => {
    setSupplierId('')
    setWarehouseId('')
    setExpectedDate('')
    setNotes('')
    setLines([{ ...emptyLine }])
  }

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    const valid = lines.filter((l) => l.item_id && Number(l.quantity) > 0)
    if (!supplierId || !warehouseId || valid.length === 0) return
    create.mutate(
      {
        supplier_id: Number(supplierId),
        warehouse_id: Number(warehouseId),
        order_date: orderDate,
        expected_date: expectedDate || null,
        notes: notes || null,
        lines: valid.map((l) => ({ item_id: Number(l.item_id), quantity: Number(l.quantity), unit_price: Number(l.unit_price) })),
      },
      { onSuccess: reset },
    )
  }

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('wh.new_po')}</CardTitle></CardHeader>
      <CardContent>
        <form className="space-y-4" onSubmit={submit}>
          <div className="flex flex-wrap items-end gap-3">
            <div className="space-y-1">
              <Label htmlFor="po-sup">{t('wh.supplier')}</Label>
              <Select id="po-sup" className="w-full sm:w-52" value={supplierId} onChange={(e) => setSupplierId(e.target.value)} required>
                <option value="">—</option>
                {suppliers.map((s) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
              </Select>
            </div>
            <div className="space-y-1">
              <Label htmlFor="po-wh">{t('wh.warehouse')}</Label>
              <Select id="po-wh" className="w-full sm:w-44" value={warehouseId} onChange={(e) => setWarehouseId(e.target.value)} required>
                <option value="">—</option>
                {warehouses.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
              </Select>
            </div>
            <div className="space-y-1">
              <Label htmlFor="po-od">{t('wh.order_date')}</Label>
              <Input id="po-od" type="date" className="w-full sm:w-40" value={orderDate} onChange={(e) => setOrderDate(e.target.value)} required />
            </div>
            <div className="space-y-1">
              <Label htmlFor="po-ed">{t('wh.expected_date')}</Label>
              <Input id="po-ed" type="date" className="w-full sm:w-40" value={expectedDate} onChange={(e) => setExpectedDate(e.target.value)} />
            </div>
          </div>

          {/* Line items */}
          <div className="space-y-2">
            <Label>{t('wh.lines')}</Label>
            {lines.map((l, i) => (
              <div key={i} className="flex flex-wrap items-end gap-2">
                <Select className="w-full sm:w-56" value={l.item_id} onChange={(e) => setLine(i, { item_id: e.target.value })}>
                  <option value="">—</option>
                  {items.map((it) => <option key={it.id} value={it.id}>{it.code} — {it.name}</option>)}
                </Select>
                <Input type="number" step="any" min="0" className="w-24" placeholder={t('wh.quantity')} value={l.quantity || ''} onChange={(e) => setLine(i, { quantity: Number(e.target.value) })} />
                <Input type="number" step="any" min="0" className="w-32" placeholder={t('wh.unit_price')} value={l.unit_price || ''} onChange={(e) => setLine(i, { unit_price: Number(e.target.value) })} />
                <span className="text-muted-foreground w-32 pb-2 text-right text-sm tabular-nums">
                  {idr((Number(l.quantity) || 0) * (Number(l.unit_price) || 0))}
                </span>
                <Button type="button" variant="ghost" size="icon" aria-label={t('wh.remove')} disabled={lines.length === 1} onClick={() => setLines((ls) => ls.filter((_, idx) => idx !== i))}>
                  <Trash2 className="h-4 w-4" />
                </Button>
              </div>
            ))}
            <Button type="button" variant="outline" size="sm" onClick={() => setLines((ls) => [...ls, { ...emptyLine }])}>
              <Plus className="h-4 w-4" /> {t('wh.add_line')}
            </Button>
          </div>

          <div className="space-y-1">
            <Label htmlFor="po-notes">{t('wh.notes')}</Label>
            <Input id="po-notes" value={notes} onChange={(e) => setNotes(e.target.value)} />
          </div>

          <div className="flex items-center gap-4">
            <Button type="submit" disabled={create.isPending}>{t('wh.create_po')}</Button>
            <span className="text-sm font-medium">{t('wh.total')}: <span className="tabular-nums">{idr(total)}</span></span>
            {create.isError && <span className="text-destructive text-sm">{apiError(create.error, t('wh.save_error'))}</span>}
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

function ReceiveForm({ po, onDone }: { po: PurchaseOrder; onDone: () => void }) {
  const { t } = useTranslation()
  const receive = useReceivePO()
  const [qty, setQty] = useState<Record<number, number>>({})

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    const receipts = (po.lines ?? [])
      .map((l) => ({ line_id: l.id, quantity: Number(qty[l.id]) || 0 }))
      .filter((r) => r.quantity > 0)
    if (receipts.length === 0) return
    receive.mutate({ id: po.id, receipts }, { onSuccess: () => { setQty({}); onDone() } })
  }

  return (
    <form className="space-y-3 border-t pt-4" onSubmit={submit}>
      <p className="text-sm font-semibold">{t('wh.receipt')}</p>
      {(po.lines ?? []).map((l) => {
        const outstanding = Number(l.quantity) - Number(l.received_quantity)
        return (
          <div key={l.id} className="flex items-center gap-3 text-sm">
            <span className="flex-1 truncate">{l.item ? `${l.item.code} — ${l.item.name}` : l.item_id}</span>
            <span className="text-muted-foreground w-24 text-right tabular-nums">{t('wh.outstanding')}: {outstanding}</span>
            <Input
              type="number" step="any" min="0" max={outstanding} className="w-28"
              placeholder={t('wh.receive_qty')} disabled={outstanding <= 0}
              value={qty[l.id] || ''} onChange={(e) => setQty((q) => ({ ...q, [l.id]: Number(e.target.value) }))}
            />
          </div>
        )
      })}
      <div className="flex items-center gap-3">
        <Button type="submit" size="sm" disabled={receive.isPending}>{t('wh.act_receive')}</Button>
        {receive.isError && <span className="text-destructive text-sm">{apiError(receive.error, t('wh.save_error'))}</span>}
      </div>
    </form>
  )
}

function PODetail({ id }: { id: number }) {
  const { t } = useTranslation()
  const { data: po, isLoading } = usePurchaseOrder(id)
  const canManage = useCan('warehouse.manage')
  const canApprove = useCan('warehouse.approve')
  const submit = usePOAction('submit')
  const approve = usePOAction('approve')
  const reject = usePOAction('reject')
  const cancel = usePOAction('cancel')
  const del = useDeletePO()
  const [showReceive, setShowReceive] = useState(false)

  if (isLoading || !po) return <Card><CardContent className="text-muted-foreground pt-6 text-sm">{t('common.loading')}</CardContent></Card>

  const canReceive = po.status === 'approved' || po.status === 'partially_received'
  const canCancel = ['draft', 'submitted', 'approved'].includes(po.status)

  return (
    <Card>
      <CardHeader className="flex flex-row items-start justify-between gap-3">
        <div>
          <CardTitle className="text-base">{po.po_number}</CardTitle>
          <p className="text-muted-foreground mt-0.5 text-sm">{po.supplier?.name} · {po.warehouse?.name}</p>
        </div>
        <Badge variant={STATUS_VARIANT[po.status]}>{t(`wh.status_${po.status}`)}</Badge>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
          <div><p className="text-muted-foreground text-xs">{t('wh.order_date')}</p>{fmtDate(po.order_date)}</div>
          <div><p className="text-muted-foreground text-xs">{t('wh.expected_date')}</p>{fmtDate(po.expected_date)}</div>
          <div className="col-span-2"><p className="text-muted-foreground text-xs">{t('wh.total')}</p><span className="font-semibold tabular-nums">{idr(Number(po.total_amount))}</span></div>
        </div>

        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.items')}</TableHead>
                <TableHead className="text-right">{t('wh.quantity')}</TableHead>
                <TableHead className="text-right">{t('wh.received')}</TableHead>
                <TableHead className="text-right">{t('wh.unit_price')}</TableHead>
                <TableHead className="text-right">{t('wh.subtotal')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {(po.lines ?? []).map((l) => (
                <TableRow key={l.id}>
                  <TableCell>{l.item ? `${l.item.code} — ${l.item.name}` : l.item_id}</TableCell>
                  <TableCell className="text-right tabular-nums">{Number(l.quantity)} {l.item?.unit}</TableCell>
                  <TableCell className="text-right tabular-nums">{Number(l.received_quantity)}</TableCell>
                  <TableCell className="text-right tabular-nums">{idr(Number(l.unit_price))}</TableCell>
                  <TableCell className="text-right tabular-nums">{idr(l.subtotal)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>

        {po.approval_note && <p className="text-muted-foreground text-sm">{t('wh.approval_note')}: {po.approval_note}</p>}

        {/* Lifecycle actions */}
        <div className="flex flex-wrap gap-2">
          {po.status === 'draft' && canManage && (
            <>
              <Button size="sm" disabled={submit.isPending} onClick={() => submit.mutate({ id: po.id })}>{t('wh.act_submit')}</Button>
              <Button size="sm" variant="outline" disabled={del.isPending} onClick={() => del.mutate(po.id)}>{t('wh.act_delete')}</Button>
            </>
          )}
          {po.status === 'submitted' && canApprove && (
            <>
              <Button size="sm" disabled={approve.isPending} onClick={() => approve.mutate({ id: po.id })}>{t('wh.act_approve')}</Button>
              <Button size="sm" variant="destructive" disabled={reject.isPending} onClick={() => reject.mutate({ id: po.id })}>{t('wh.act_reject')}</Button>
            </>
          )}
          {canReceive && canManage && (
            <Button size="sm" variant="outline" onClick={() => setShowReceive((v) => !v)}>{t('wh.act_receive')}</Button>
          )}
          {canCancel && canManage && po.status !== 'draft' && (
            <Button size="sm" variant="ghost" disabled={cancel.isPending} onClick={() => cancel.mutate({ id: po.id })}>{t('wh.act_cancel')}</Button>
          )}
        </div>

        {showReceive && canReceive && canManage && <ReceiveForm po={po} onDone={() => setShowReceive(false)} />}
      </CardContent>
    </Card>
  )
}

export function ProcurementPage() {
  const { t } = useTranslation()
  const canManage = useCan('warehouse.manage')
  const [status, setStatus] = useState<POStatus | ''>('')
  const { data: pos = [] } = usePurchaseOrders(status)
  const [selected, setSelected] = useState<number | null>(null)

  const STATUSES: POStatus[] = ['draft', 'submitted', 'approved', 'partially_received', 'received', 'rejected', 'cancelled']

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('wh.proc_title')}</h1>
        <p className="text-muted-foreground text-sm">{t('wh.proc_subtitle')}</p>
      </div>

      {canManage && <CreatePOForm />}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <CardTitle className="text-base">{t('wh.po_list')}</CardTitle>
            <Select className="w-full sm:w-44" value={status} onChange={(e) => setStatus(e.target.value as POStatus | '')}>
              <option value="">{t('wh.all_status')}</option>
              {STATUSES.map((s) => <option key={s} value={s}>{t(`wh.status_${s}`)}</option>)}
            </Select>
          </CardHeader>
          <CardContent>
            <div className="rounded-md border overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>{t('wh.po_number')}</TableHead>
                    <TableHead>{t('wh.supplier')}</TableHead>
                    <TableHead className="text-right">{t('wh.total')}</TableHead>
                    <TableHead>{t('wh.status')}</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {pos.length === 0 ? (
                    <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('wh.no_pos')}</TableCell></TableRow>
                  ) : (
                    pos.map((po) => (
                      <TableRow
                        key={po.id}
                        onClick={() => setSelected(po.id)}
                        className={`cursor-pointer ${selected === po.id ? 'bg-accent' : ''}`}
                      >
                        <TableCell className="font-medium">{po.po_number}</TableCell>
                        <TableCell className="truncate">{po.supplier?.name ?? po.supplier_id}</TableCell>
                        <TableCell className="text-right tabular-nums">{idr(Number(po.total_amount))}</TableCell>
                        <TableCell><Badge variant={STATUS_VARIANT[po.status]}>{t(`wh.status_${po.status}`)}</Badge></TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
              </Table>
            </div>
          </CardContent>
        </Card>

        {selected != null ? (
          <PODetail id={selected} />
        ) : (
          <Card><CardContent className="text-muted-foreground pt-6 text-sm">{t('wh.select_po')}</CardContent></Card>
        )}
      </div>
    </div>
  )
}
