import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export const STAGES = ['applied', 'screening', 'interview', 'offer', 'hired', 'rejected'] as const
export type Stage = (typeof STAGES)[number]

export type Vacancy = {
  id: number
  title: string
  status: 'draft' | 'open' | 'closed'
  openings: number
  employment_type: string | null
  applications_count?: number
  position?: { id: number; title: string } | null
}

export type Candidate = { id: number; full_name: string; email: string | null; phone: string | null }

export type Application = {
  id: number
  vacancy_id: number
  candidate_id: number
  stage: Stage
  score: string | null
  candidate?: Candidate
}

export function useVacancies() {
  return useQuery({
    queryKey: ['vacancies'],
    queryFn: async () => (await api.get<{ data: Vacancy[] }>('/recruitment/vacancies')).data.data,
  })
}

export function useCreateVacancy() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { title: string; openings?: number; employment_type?: string }) =>
      (await api.post('/recruitment/vacancies', { status: 'open', ...payload })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['vacancies'] }),
  })
}

export function useCandidates() {
  return useQuery({
    queryKey: ['candidates'],
    queryFn: async () => (await api.get<{ data: { data: Candidate[] } }>('/recruitment/candidates')).data.data.data,
  })
}

export function useCreateCandidate() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { full_name: string; email?: string; phone?: string; source?: string }) =>
      (await api.post<{ data: Candidate }>('/recruitment/candidates', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['candidates'] }),
  })
}

export function useApplications(vacancyId: number | null) {
  return useQuery({
    queryKey: ['applications', vacancyId],
    enabled: !!vacancyId,
    queryFn: async () => {
      const { data } = await api.get<{ data: Application[]; board: Record<Stage, Application[]> }>(
        `/recruitment/vacancies/${vacancyId}/applications`,
      )
      return data.board
    },
  })
}

export function useApplyCandidate(vacancyId: number | null) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (candidateId: number) =>
      (await api.post(`/recruitment/vacancies/${vacancyId}/applications`, { candidate_id: candidateId })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['applications', vacancyId] }),
  })
}

export function useMoveStage(vacancyId: number | null) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, stage }: { id: number; stage: Stage }) =>
      (await api.post(`/recruitment/applications/${id}/move`, { stage })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['applications', vacancyId] }),
  })
}

export function useHire(vacancyId: number | null) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, employee_number, join_date }: { id: number; employee_number: string; join_date: string }) =>
      (await api.post(`/recruitment/applications/${id}/hire`, { employee_number, join_date })).data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['applications', vacancyId] })
      qc.invalidateQueries({ queryKey: ['employees'] })
    },
  })
}
