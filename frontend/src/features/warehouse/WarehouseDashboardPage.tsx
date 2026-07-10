import { useTranslation } from 'react-i18next'
import { AlertTriangle, Boxes, ClipboardList, Coins, Package, Warehouse as WarehouseIcon } from 'lucide-react'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { useWarehouseMutations, useWarehouseOverview } from './dashboard-api'
import type { MovementType } from './stock-api'

const idr = (n: number) => n.toLocaleString('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
const fmtDate = (s: string) => new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' })

const MOVE_VARIANT: Record<MovementType, 'success' | 'destructive' | 'info' | 'warning'> = {
  in: 'success',
  out: 'destructive',
  transfer: 'info',
  adjust: 'warning',
}

function Kpi({ icon: Icon, label, value, accent }: { icon: typeof Package; label: string; value: string | number; accent?: boolean }) {
  return (
    <Card>
      <CardContent className="flex items-center gap-3 pt-6">
        <span className={`grid h-10 w-10 flex-none place-items-center rounded-lg ${accent ? 'bg-warning-soft text-warning' : 'bg-accent text-primary'}`}>
          <Icon className="h-5 w-5" />
        </span>
        <div className="min-w-0">
          <div className="truncate text-xl font-bold tracking-tight tabular-nums">{value}</div>
          <div className="text-muted-foreground truncate text-xs">{label}</div>
        </div>
      </CardContent>
    </Card>
  )
}

export function WarehouseDashboardPage() {
  const { t } = useTranslation()
  const { data, isLoading } = useWarehouseOverview()
  const { data: mut } = useWarehouseMutations()

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{t('wh.dash_title')}</h1>
        <p className="text-muted-foreground text-sm">{t('wh.dash_subtitle')}</p>
      </div>

      {isLoading || !data ? (
        <p className="text-muted-foreground text-sm">{t('common.loading')}</p>
      ) : (
        <>
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <Kpi icon={Coins} label={t('wh.kpi_value')} value={idr(data.summary.inventory_value)} />
            <Kpi icon={AlertTriangle} label={t('wh.kpi_low_stock')} value={data.summary.low_stock_count} accent={data.summary.low_stock_count > 0} />
            <Kpi icon={Package} label={t('wh.kpi_items')} value={data.summary.total_items} />
            <Kpi icon={WarehouseIcon} label={t('wh.kpi_warehouses')} value={data.summary.total_warehouses} />
            <Kpi icon={ClipboardList} label={t('wh.kpi_pending_po')} value={data.summary.pending_purchase_orders} />
            <Kpi icon={Boxes} label={t('wh.kpi_pending_req')} value={data.summary.pending_requests} />
          </div>

          <div className="grid gap-6 lg:grid-cols-2">
            {/* Low stock */}
            <Card>
              <CardHeader><CardTitle className="text-base">{t('wh.low_stock')}</CardTitle></CardHeader>
              <CardContent>
                <div className="rounded-md border overflow-x-auto">
                  <Table>
                    <TableHeader>
                      <TableRow>
                        <TableHead>{t('wh.items')}</TableHead>
                        <TableHead className="text-right">{t('wh.on_hand')}</TableHead>
                        <TableHead className="text-right">{t('wh.min_stock')}</TableHead>
                        <TableHead className="text-right">{t('wh.shortfall')}</TableHead>
                      </TableRow>
                    </TableHeader>
                    <TableBody>
                      {data.low_stock.length === 0 ? (
                        <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('wh.no_low_stock')}</TableCell></TableRow>
                      ) : (
                        data.low_stock.map((r) => (
                          <TableRow key={r.id}>
                            <TableCell className="font-medium">{r.code} — {r.name}</TableCell>
                            <TableCell className="text-right tabular-nums">{r.on_hand} {r.unit}</TableCell>
                            <TableCell className="text-right tabular-nums">{r.min_stock}</TableCell>
                            <TableCell className="text-destructive text-right font-medium tabular-nums">-{r.shortfall}</TableCell>
                          </TableRow>
                        ))
                      )}
                    </TableBody>
                  </Table>
                </div>
              </CardContent>
            </Card>

            {/* Top value */}
            <Card>
              <CardHeader><CardTitle className="text-base">{t('wh.top_value')}</CardTitle></CardHeader>
              <CardContent>
                <div className="rounded-md border overflow-x-auto">
                  <Table>
                    <TableHeader>
                      <TableRow>
                        <TableHead>{t('wh.items')}</TableHead>
                        <TableHead className="text-right">{t('wh.on_hand')}</TableHead>
                        <TableHead className="text-right">{t('wh.avg_cost')}</TableHead>
                        <TableHead className="text-right">{t('wh.value')}</TableHead>
                      </TableRow>
                    </TableHeader>
                    <TableBody>
                      {data.top_value.length === 0 ? (
                        <TableRow><TableCell colSpan={4} className="text-muted-foreground">{t('wh.empty')}</TableCell></TableRow>
                      ) : (
                        data.top_value.map((r) => (
                          <TableRow key={r.id}>
                            <TableCell className="font-medium">{r.code} — {r.name}</TableCell>
                            <TableCell className="text-right tabular-nums">{r.on_hand} {r.unit}</TableCell>
                            <TableCell className="text-right tabular-nums">{idr(r.avg_cost)}</TableCell>
                            <TableCell className="text-right font-medium tabular-nums">{idr(r.value)}</TableCell>
                          </TableRow>
                        ))
                      )}
                    </TableBody>
                  </Table>
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Mutation report */}
          {mut && (
            <Card>
              <CardHeader className="flex flex-row items-center justify-between">
                <CardTitle className="text-base">{t('wh.mutations')}</CardTitle>
                <span className="text-muted-foreground text-xs">{t('wh.period_this_month')}</span>
              </CardHeader>
              <CardContent className="space-y-4">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                  {(['in', 'out', 'transfer', 'adjust'] as MovementType[]).map((type) => (
                    <div key={type} className="rounded-lg border p-3">
                      <Badge variant={MOVE_VARIANT[type]}>{t(`wh.move_${type}`)}</Badge>
                      <div className="mt-2 text-lg font-bold tabular-nums">{mut.by_type[type].quantity}</div>
                      <div className="text-muted-foreground text-xs">{mut.by_type[type].count}×</div>
                    </div>
                  ))}
                </div>

                <div>
                  <p className="mb-2 text-sm font-semibold">{t('wh.recent_movements')}</p>
                  <div className="rounded-md border overflow-x-auto">
                    <Table>
                      <TableHeader>
                        <TableRow>
                          <TableHead>{t('wh.date')}</TableHead>
                          <TableHead>{t('wh.items')}</TableHead>
                          <TableHead>{t('wh.warehouses')}</TableHead>
                          <TableHead>{t('wh.type')}</TableHead>
                          <TableHead className="text-right">{t('wh.quantity')}</TableHead>
                        </TableRow>
                      </TableHeader>
                      <TableBody>
                        {mut.recent.length === 0 ? (
                          <TableRow><TableCell colSpan={5} className="text-muted-foreground">{t('wh.empty')}</TableCell></TableRow>
                        ) : (
                          mut.recent.map((m) => (
                            <TableRow key={m.id}>
                              <TableCell className="whitespace-nowrap">{fmtDate(m.moved_at)}</TableCell>
                              <TableCell>{m.item ? `${m.item.code} — ${m.item.name}` : '—'}</TableCell>
                              <TableCell>{m.warehouse?.name ?? '—'}</TableCell>
                              <TableCell><Badge variant={MOVE_VARIANT[m.type]}>{t(`wh.move_${m.type}`)}</Badge></TableCell>
                              <TableCell className={`text-right font-medium tabular-nums ${m.quantity < 0 ? 'text-destructive' : 'text-success'}`}>
                                {m.quantity > 0 ? '+' : ''}{m.quantity}
                              </TableCell>
                            </TableRow>
                          ))
                        )}
                      </TableBody>
                    </Table>
                  </div>
                </div>
              </CardContent>
            </Card>
          )}
        </>
      )}
    </div>
  )
}
