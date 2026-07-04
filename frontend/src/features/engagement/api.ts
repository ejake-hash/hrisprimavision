import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Announcement = { id: number; title: string; body: string; published_at: string | null }
export type Signature = {
  id: number
  employee_id: number
  title: string
  status: 'pending' | 'signed' | 'declined'
  signer_name: string | null
  signed_at: string | null
  employee?: { id: number; full_name: string } | null
}

export function useAnnouncements() {
  return useQuery({ queryKey: ['announcements'], queryFn: async () => (await api.get<{ data: Announcement[] }>('/engagement/announcements')).data.data })
}
export function useCreateAnnouncement() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { title: string; body: string }) => (await api.post('/engagement/announcements', { ...payload, publish: true })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['announcements'] }),
  })
}

export function useSignatures() {
  return useQuery({ queryKey: ['signatures'], queryFn: async () => (await api.get<{ data: Signature[] }>('/engagement/signatures')).data.data })
}
export function useSignDocument() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, signer_name }: { id: number; signer_name: string }) => (await api.post(`/engagement/signatures/${id}/sign`, { signer_name })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['signatures'] }),
  })
}
