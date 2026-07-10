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
import { useAuthStore } from '@/stores/auth'
import {
  useCreateItemRequest,
  useDeleteItemRequest,
  useIRAction,
  useIssueItemRequest,
  useItemRequest,
  useItemRequests,
  useWarehouseLookup,
  type IRStatus,
  type ItemRequest,
} from './item-request-api'

const STATUS_VARIANT: Record<IRStatus, 'neutral' | 'info' | 'success' | 'warning' | 'destructive'> = {
  draft: 'neutral',
  submitted: 'info',
  approved: 'success',
  partially_issued: 'warning',
  issued: 'success',
  rejected: 'destructive',
  cancelled: 'neutral',
}

const fmtDate = (s?: string | null) =>
  s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'

function apiError(e: unknown, fallback: string): string {
  const err = e as { response?: { data?: { message?: string } } }
  return err?.response?.data?.message ?? fallback
}

type DraftLine = { item_id: string; quantity: number }
const emptyLine: DraftLine = { item_id: '', quantity: 1 }

function CreateRequestForm() {
  const { t } = useTranslation()
  const { data: lookup } = useWarehouseLookup()
  const create = useCreateItemRequest()

  const [warehouseId, setWarehouseId] = useState('')
  const [neededDate, setNeededDate] = useState('')
  const [purpose, setPurpose] = useState('')
  const [lines, setLines] = useState<DraftLine[]>([{ ...emptyLine }])

  const setLine = (i: number, patch: Partial<DraftLine>) =>
    setLines((ls) => ls.map((l, idx) => (idx === i ? { ...l, ...patch } : l)))
  const reset = () => {
    setWarehouseId('')
    setNeededDate('')
    setPurpose('')
    setLines([{ ...emptyLine }])
  }

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    const valid = lines.filter((l) => l.item_id && Number(l.quantity) > 0)
    if (!warehouseId || valid.length === 0) return
    create.mutate(
      {
        warehouse_id: Number(warehouseId),
        needed_date: neededDate || null,
        purpose: purpose || null,
        lines: valid.map((l) => ({ item_id: Number(l.item_id), quantity: Number(l.quantity) })),
      },
      { onSuccess: reset },
    )
  }

  return (
    <Card>
      <CardHeader><CardTitle className="text-base">{t('wh.new_request')}</CardTitle></CardHeader>
      <CardContent>
        <form className="space-y-4" onSubmit={submit}>
          <div className="flex flex-wrap items-end gap-3">
            <div className="space-y-1">
              <Label htmlFor="ir-wh">{t('wh.warehouse')}</Label>
              <Select id="ir-wh" className="w-full sm:w-48" value={warehouseId} onChange={(e) => setWarehouseId(e.target.value)} required>
                <option value="">—</option>
                {lookup?.warehouses.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
              </Select>
            </div>
            <div className="space-y-1">
              <Label htmlFor="ir-nd">{t('wh.needed_date')}</Label>
              <Input id="ir-nd" type="date" className="w-full sm:w-40" value={neededDate} onChange={(e) => setNeededDate(e.target.value)} />
            </div>
            <div className="flex-1 space-y-1">
              <Label htmlFor="ir-pp">{t('wh.purpose')}</Label>
              <Input id="ir-pp" className="w-full" value={purpose} onChange={(e) => setPurpose(e.target.value)} />
            </div>
          </div>

          <div className="space-y-2">
            <Label>{t('wh.lines')}</Label>
            {lines.map((l, i) => (
              <div key={i} className="flex flex-wrap items-end gap-2">
                <Select className="w-full sm:w-64" value={l.item_id} onChange={(e) => setLine(i, { item_id: e.target.value })}>
                  <option value="">—</option>
                  {lookup?.items.map((it) => <option key={it.id} value={it.id}>{it.code} — {it.name}</option>)}
                </Select>
                <Input type="number" step="any" min="0" className="w-28" placeholder={t('wh.quantity')} value={l.quantity || ''} onChange={(e) => setLine(i, { quantity: Number(e.target.value) })} />
                <Button type="button" variant="ghost" size="icon" aria-label={t('wh.remove')} disabled={lines.length === 1} onClick={() => setLines((ls) => ls.filter((_, idx) => idx !== i))}>
                  <Trash2 className="h-4 w-4" />
                </Button>
              </div>
            ))}
            <Button type="button" variant="outline" size="sm" onClick={() => setLines((ls) => [...ls, { ...emptyLine }])}>
              <Plus className="h-4 w-4" /> {t('wh.add_line')}
            </Button>
          </div>

          <div className="flex items-center gap-4">
            <Button type="submit" disabled={create.isPending}>{t('wh.create_request')}</Button>
            {create.isError && <span className="text-destructive text-sm">{apiError(create.error, t('wh.save_error'))}</span>}
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

function IssueForm({ ir, onDone }: { ir: ItemRequest; onDone: () => void }) {
  const { t } = useTranslation()
  const issue = useIssueItemRequest()
  const [qty, setQty] = useState<Record<number, number>>({})

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    const issues = (ir.lines ?? [])
      .map((l) => ({ line_id: l.id, quantity: Number(qty[l.id]) || 0 }))
      .filter((r) => r.quantity > 0)
    if (issues.length === 0) return
    issue.mutate({ id: ir.id, issues }, { onSuccess: () => { setQty({}); onDone() } })
  }

  return (
    <form className="space-y-3 border-t pt-4" onSubmit={submit}>
      <p className="text-sm font-semibold">{t('wh.issuance')}</p>
      {(ir.lines ?? []).map((l) => {
        const outstanding = Number(l.quantity) - Number(l.issued_quantity)
        return (
          <div key={l.id} className="flex items-center gap-3 text-sm">
            <span className="flex-1 truncate">{l.item ? `${l.item.code} — ${l.item.name}` : l.item_id}</span>
            <span className="text-muted-foreground w-24 text-right tabular-nums">{t('wh.outstanding')}: {outstanding}</span>
            <Input
              type="number" step="any" min="0" max={outstanding} className="w-28"
              placeholder={t('wh.issue_qty')} disabled={outstanding <= 0}
              value={qty[l.id] || ''} onChange={(e) => setQty((q) => ({ ...q, [l.id]: Number(e.target.value) }))}
            />
          </div>
        )
      })}
      <div className="flex items-center gap-3">
        <Button type="submit" size="sm" disabled={issue.isPending}>{t('wh.act_issue')}</Button>
        {issue.isError && <span className="text-destructive text-sm">{apiError(issue.error, t('wh.save_error'))}</span>}
      </div>
    </form>
  )
}

function RequestDetail({ id }: { id: number }) {
  const { t } = useTranslation()
  const { data: ir, isLoading } = useItemRequest(id)
  const userId = useAuthStore((s) => s.user?.id)
  const canApprove = useCan('warehouse.approve')
  const canManage = useCan('warehouse.manage')
  const submit = useIRAction('submit')
  const approve = useIRAction('approve')
  const reject = useIRAction('reject')
  const cancel = useIRAction('cancel')
  const del = useDeleteItemRequest()
  const [showIssue, setShowIssue] = useState(false)

  if (isLoading || !ir) return <Card><CardContent className="text-muted-foreground pt-6 text-sm">{t('common.loading')}</CardContent></Card>

  const isOwner = ir.requester_id === userId
  const canReview = canApprove || canManage
  const canIssue = ir.status === 'approved' || ir.status === 'partially_issued'
  const canCancel = ['draft', 'submitted', 'approved'].includes(ir.status) && (isOwner || canReview)

  return (
    <Card>
      <CardHeader className="flex flex-row items-start justify-between gap-3">
        <div>
          <CardTitle className="text-base">{ir.request_number}</CardTitle>
          <p className="text-muted-foreground mt-0.5 text-sm">{ir.requester_name} · {ir.warehouse?.name}</p>
        </div>
        <Badge variant={STATUS_VARIANT[ir.status]}>{t(`wh.status_${ir.status}`)}</Badge>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
          <div><p className="text-muted-foreground text-xs">{t('wh.needed_date')}</p>{fmtDate(ir.needed_date)}</div>
          <div><p className="text-muted-foreground text-xs">{t('wh.purpose')}</p>{ir.purpose ?? '—'}</div>
        </div>

        <div className="rounded-md border overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('wh.items')}</TableHead>
                <TableHead className="text-right">{t('wh.quantity')}</TableHead>
                <TableHead className="text-right">{t('wh.issued')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {(ir.lines ?? []).map((l) => (
                <TableRow key={l.id}>
                  <TableCell>{l.item ? `${l.item.code} — ${l.item.name}` : l.item_id}</TableCell>
                  <TableCell className="text-right tabular-nums">{Number(l.quantity)} {l.item?.unit}</TableCell>
                  <TableCell className="text-right tabular-nums">{Number(l.issued_quantity)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>

        {ir.approval_note && <p className="text-muted-foreground text-sm">{t('wh.approval_note')}: {ir.approval_note}</p>}

        <div className="flex flex-wrap gap-2">
          {ir.status === 'draft' && isOwner && (
            <>
              <Button size="sm" disabled={submit.isPending} onClick={() => submit.mutate({ id: ir.id })}>{t('wh.act_submit')}</Button>
              <Button size="sm" variant="outline" disabled={del.isPending} onClick={() => del.mutate(ir.id)}>{t('wh.act_delete')}</Button>
            </>
          )}
          {ir.status === 'submitted' && canApprove && (
            <>
              <Button size="sm" disabled={approve.isPending} onClick={() => approve.mutate({ id: ir.id })}>{t('wh.act_approve')}</Button>
              <Button size="sm" variant="destructive" disabled={reject.isPending} onClick={() => reject.mutate({ id: ir.id })}>{t('wh.act_reject')}</Button>
            </>
          )}
          {canIssue && canManage && (
            <Button size="sm" variant="outline" onClick={() => setShowIssue((v) => !v)}>{t('wh.act_issue')}</Button>
          )}
          {canCancel && ir.status !== 'draft' && (
            <Button size="sm" variant="ghost" disabled={cancel.isPending} onClick={() => cancel.mutate({ id: ir.id })}>{t('wh.act_cancel')}</Button>
          )}
        </div>

        {showIssue && canIssue && canManage && <IssueForm ir={ir} onDone={() => setShowIssue(false)} />}
      </CardContent>
    </Card>
  )
}

export function ItemRequestsPage() {
  const { t } = useTranslation()
  const canRequest = useCan('warehouse.request')
  const [status, setStatus] = useState<IRStatus | ''>('')
  const { data: requests = [] } = useItemRequests(status)
  const [selected, setSelected] = useState<number | null>(null)

  const STATUSES: IRStatus[] = ['draft', 'submitted', 'approved', 'partially_issued', 'issued', 'rejected', 'cancelled']

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('wh.ir_title')}</h1>
        <p className="text-muted-foreground text-sm">{t('wh.ir_subtitle')}</p>
      </div>

      {canRequest && <CreateRequestForm />}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <CardTitle className="text-base">{t('wh.request_list')}</CardTitle>
            <Select className="w-full sm:w-44" value={status} onChange={(e) => setStatus(e.target.value as IRStatus | '')}>
              <option value="">{t('wh.all_status')}</option>
              {STATUSES.map((s) => <option key={s} value={s}>{t(`wh.status_${s}`)}</option>)}
            </Select>
          </CardHeader>
          <CardContent>
            <div className="rounded-md border overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>{t('wh.request_number')}</TableHead>
                    <TableHead>{t('wh.requester')}</TableHead>
                    <TableHead>{t('wh.status')}</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {requests.length === 0 ? (
                    <TableRow><TableCell colSpan={3} className="text-muted-foreground">{t('wh.no_requests')}</TableCell></TableRow>
                  ) : (
                    requests.map((ir) => (
                      <TableRow
                        key={ir.id}
                        onClick={() => setSelected(ir.id)}
                        className={`cursor-pointer ${selected === ir.id ? 'bg-accent' : ''}`}
                      >
                        <TableCell className="font-medium">{ir.request_number}</TableCell>
                        <TableCell className="truncate">{ir.requester_name}</TableCell>
                        <TableCell><Badge variant={STATUS_VARIANT[ir.status]}>{t(`wh.status_${ir.status}`)}</Badge></TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
              </Table>
            </div>
          </CardContent>
        </Card>

        {selected != null ? (
          <RequestDetail id={selected} />
        ) : (
          <Card><CardContent className="text-muted-foreground pt-6 text-sm">{t('wh.select_request')}</CardContent></Card>
        )}
      </div>
    </div>
  )
}
