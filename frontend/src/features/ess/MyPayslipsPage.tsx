import { useTranslation } from 'react-i18next'
import { downloadMyPayslipPdf, useMyPayslips } from './myPayslipApi'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'

const rupiah = (v: number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v))
const MONTHS = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

export function MyPayslipsPage() {
  const { t } = useTranslation()
  const { data: payslips = [] } = useMyPayslips()

  return (
    <div className="mx-auto max-w-md space-y-6 pb-8">
      <h1 className="text-2xl font-bold tracking-tight">{t('mypayslip.title')}</h1>

      {payslips.length === 0 ? (
        <p className="text-muted-foreground text-sm">{t('mypayslip.empty')}</p>
      ) : (
        payslips.map((p) => (
          <Card key={p.id}>
            <CardContent className="space-y-2 pt-6">
              <div className="flex items-center justify-between">
                <div>
                  <p className="font-semibold">
                    {MONTHS[p.period_month]} {p.period_year}
                    {p.type !== 'regular' && <Badge variant="info" className="ml-2">{p.type.toUpperCase()}</Badge>}
                  </p>
                  <p className="text-muted-foreground text-xs">{t('mypayslip.take_home')}</p>
                </div>
                <p className="text-xl font-bold">{rupiah(p.net)}</p>
              </div>
              <div className="text-muted-foreground grid grid-cols-3 gap-1 border-t pt-2 text-xs">
                <span>{t('mypayslip.gross')}: {rupiah(p.gross)}</span>
                <span>BPJS: {rupiah(p.bpjs_employee)}</span>
                <span>PPh21: {rupiah(p.pph21)}</span>
              </div>
              <Button
                variant="outline"
                size="sm"
                className="w-full"
                onClick={() => downloadMyPayslipPdf(p.id, `slip-gaji-${p.period_year}${String(p.period_month).padStart(2, '0')}.pdf`)}
              >
                📄 {t('mypayslip.download')}
              </Button>
            </CardContent>
          </Card>
        ))
      )}
    </div>
  )
}
