import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Cycle = { id: number; name: string; type: string; status: string; goals_count?: number; reviews_count?: number }
export type Goal = {
  id: number
  employee_id: number
  title: string
  type: 'okr' | 'kpi'
  target: string | null
  progress: string
  status: string
  cycle?: { id: number; name: string } | null
  employee?: { id: number; full_name: string } | null
}
export type Review = {
  id: number
  employee_id: number
  rating: string | null
  box9: string | null
  comments: string | null
  status: 'draft' | 'submitted'
  employee?: { id: number; full_name: string } | null
  cycle?: { id: number; name: string } | null
}

export function useCycles() {
  return useQuery({ queryKey: ['perf-cycles'], queryFn: async () => (await api.get<{ data: Cycle[] }>('/performance/cycles')).data.data })
}
export function useCreateCycle() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { name: string; type: string }) => (await api.post('/performance/cycles', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['perf-cycles'] }),
  })
}

export function useGoals() {
  return useQuery({ queryKey: ['perf-goals'], queryFn: async () => (await api.get<{ data: Goal[] }>('/performance/goals')).data.data })
}
export function useCreateGoal() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { title: string; type: string; cycle_id?: number | null }) => (await api.post('/performance/goals', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['perf-goals'] }),
  })
}
export function useUpdateGoal() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, progress }: { id: number; progress: number }) => (await api.put(`/performance/goals/${id}`, { progress })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['perf-goals'] }),
  })
}

export function useReviews() {
  return useQuery({ queryKey: ['perf-reviews'], queryFn: async () => (await api.get<{ data: Review[] }>('/performance/reviews')).data.data })
}
