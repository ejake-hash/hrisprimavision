import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Course = { id: number; title: string; description: string | null; is_mandatory: boolean; enrollments_count?: number }
export type Enrollment = {
  id: number
  course_id: number
  employee_id: number
  progress: string
  completed_at: string | null
  certificate_path: string | null
  course?: { id: number; title: string; is_mandatory?: boolean } | null
}

export function useCourses() {
  return useQuery({ queryKey: ['courses'], queryFn: async () => (await api.get<{ data: Course[] }>('/learning/courses')).data.data })
}
export function useCreateCourse() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { title: string; description?: string; is_mandatory?: boolean }) => (await api.post('/learning/courses', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['courses'] }),
  })
}

export function useEnrollments() {
  return useQuery({ queryKey: ['enrollments'], queryFn: async () => (await api.get<{ data: Enrollment[] }>('/learning/enrollments')).data.data })
}
export function useEnroll() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (courseId: number) => (await api.post('/learning/enrollments', { course_id: courseId })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['enrollments'] }),
  })
}
export function useUpdateProgress() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, progress }: { id: number; progress: number }) => (await api.put(`/learning/enrollments/${id}/progress`, { progress })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['enrollments'] }),
  })
}
