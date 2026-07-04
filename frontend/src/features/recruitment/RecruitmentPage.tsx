import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  STAGES,
  useApplications,
  useApplyCandidate,
  useCandidates,
  useCreateCandidate,
  useCreateVacancy,
  useHire,
  useMoveStage,
  useVacancies,
  type Stage,
} from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'

const STAGE_STYLE: Record<Stage, string> = {
  applied: 'border-t-slate-400',
  screening: 'border-t-blue-400',
  interview: 'border-t-purple-400',
  offer: 'border-t-amber-400',
  hired: 'border-t-green-500',
  rejected: 'border-t-red-400',
}

export function RecruitmentPage() {
  const { t } = useTranslation()
  const { data: vacancies = [] } = useVacancies()
  const { data: candidates = [] } = useCandidates()
  const createVacancy = useCreateVacancy()
  const createCandidate = useCreateCandidate()
  const [vacancyId, setVacancyId] = useState<number | null>(null)
  const { data: board } = useApplications(vacancyId)
  const apply = useApplyCandidate(vacancyId)
  const move = useMoveStage(vacancyId)
  const hire = useHire(vacancyId)

  const [newVacancy, setNewVacancy] = useState('')
  const [newCandidate, setNewCandidate] = useState({ full_name: '', email: '' })
  const [applyCandidateId, setApplyCandidateId] = useState(0)

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('recruitment.title')}</h1>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('recruitment.vacancies')}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            <form
              className="flex items-end gap-2"
              onSubmit={(e) => {
                e.preventDefault()
                if (!newVacancy.trim()) return
                createVacancy.mutate({ title: newVacancy }, { onSuccess: () => setNewVacancy('') })
              }}
            >
              <div className="flex-1 space-y-1">
                <Label htmlFor="vac">{t('recruitment.new_vacancy')}</Label>
                <Input id="vac" value={newVacancy} onChange={(e) => setNewVacancy(e.target.value)} />
              </div>
              <Button type="submit" disabled={createVacancy.isPending}>
                {t('recruitment.add')}
              </Button>
            </form>
            <div className="space-y-1">
              {vacancies.map((v) => (
                <button
                  key={v.id}
                  onClick={() => setVacancyId(v.id)}
                  className={`flex w-full items-center justify-between rounded-md border px-3 py-2 text-left text-sm hover:bg-muted ${vacancyId === v.id ? 'bg-muted font-semibold' : ''}`}
                >
                  <span>{v.title}</span>
                  <span className="text-muted-foreground text-xs">
                    {v.status} · {v.applications_count ?? 0} pelamar
                  </span>
                </button>
              ))}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('recruitment.candidates')}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            <form
              className="flex flex-wrap items-end gap-2"
              onSubmit={(e) => {
                e.preventDefault()
                if (!newCandidate.full_name.trim()) return
                createCandidate.mutate(newCandidate, { onSuccess: () => setNewCandidate({ full_name: '', email: '' }) })
              }}
            >
              <div className="space-y-1">
                <Label>{t('recruitment.candidate_name')}</Label>
                <Input value={newCandidate.full_name} onChange={(e) => setNewCandidate({ ...newCandidate, full_name: e.target.value })} />
              </div>
              <div className="space-y-1">
                <Label>Email</Label>
                <Input value={newCandidate.email} onChange={(e) => setNewCandidate({ ...newCandidate, email: e.target.value })} />
              </div>
              <Button type="submit" disabled={createCandidate.isPending}>
                {t('recruitment.add')}
              </Button>
            </form>
            {vacancyId && (
              <div className="flex items-end gap-2 border-t pt-3">
                <div className="flex-1 space-y-1">
                  <Label>{t('recruitment.apply_to_vacancy')}</Label>
                  <Select
                    className="w-full"
                    value={applyCandidateId}
                    onChange={(e) => setApplyCandidateId(Number(e.target.value))}
                  >
                    <option value={0}>—</option>
                    {candidates.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.full_name}
                      </option>
                    ))}
                  </Select>
                </div>
                <Button disabled={!applyCandidateId || apply.isPending} onClick={() => apply.mutate(applyCandidateId)}>
                  {t('recruitment.apply')}
                </Button>
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      {vacancyId && board && (
        <div className="overflow-x-auto">
          <div className="flex min-w-max gap-3">
            {STAGES.map((stage) => (
              <div key={stage} className={`w-56 shrink-0 rounded-md border border-t-4 bg-muted/30 ${STAGE_STYLE[stage]}`}>
                <div className="border-b px-3 py-2 text-sm font-semibold">
                  {t(`recruitment.stage.${stage}`)} <span className="text-muted-foreground">({board[stage]?.length ?? 0})</span>
                </div>
                <div className="space-y-2 p-2">
                  {(board[stage] ?? []).map((app) => (
                    <div key={app.id} className="rounded border bg-background p-2 text-sm shadow-sm">
                      <p className="font-medium">{app.candidate?.full_name}</p>
                      {app.candidate?.email && <p className="text-muted-foreground truncate text-xs">{app.candidate.email}</p>}
                      {stage !== 'hired' && (
                        <div className="mt-2 flex flex-wrap gap-1">
                          <Select
                            className="h-7 rounded px-1 text-xs sm:w-auto"
                            value={stage}
                            onChange={(e) => move.mutate({ id: app.id, stage: e.target.value as Stage })}
                          >
                            {STAGES.filter((s) => s !== 'hired').map((s) => (
                              <option key={s} value={s}>
                                {t(`recruitment.stage.${s}`)}
                              </option>
                            ))}
                          </Select>
                          {stage === 'offer' && (
                            <Button
                              size="sm"
                              className="h-7 text-xs"
                              disabled={hire.isPending}
                              onClick={() => {
                                const num = window.prompt(t('recruitment.employee_number'))
                                if (!num) return
                                const join = window.prompt(t('recruitment.join_date'), new Date().toISOString().slice(0, 10))
                                if (!join) return
                                hire.mutate({ id: app.id, employee_number: num, join_date: join })
                              }}
                            >
                              {t('recruitment.hire')}
                            </Button>
                          )}
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}
