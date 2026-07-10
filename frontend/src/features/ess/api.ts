import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Notification = {
  id: number
  type: string
  title: string
  body: string | null
  data: Record<string, unknown> | null
  read_at: string | null
  created_at: string
}

export type InboxItem = {
  module: 'leave' | 'overtime' | 'reimbursement' | 'roster'
  id: number
  employee: { id: number; employee_number: string; full_name: string } | null
  summary: string
  created_at: string
  endpoint: string
}

export function useUnreadCount() {
  return useQuery({
    queryKey: ['ess-unread'],
    queryFn: async () => {
      const { data } = await api.get<{ data: { unread: number } }>('/ess/notifications/unread-count')
      return data.data.unread
    },
    refetchInterval: 60_000,
  })
}

export function useNotifications() {
  return useQuery({
    queryKey: ['ess-notifications'],
    queryFn: async () => {
      const { data } = await api.get<{ data: Notification[] }>('/ess/notifications')
      return data.data
    },
  })
}

export function useMarkRead() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number | 'all') => {
      if (id === 'all') return (await api.post('/ess/notifications/read-all')).data
      return (await api.post(`/ess/notifications/${id}/read`)).data
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['ess-unread'] })
      qc.invalidateQueries({ queryKey: ['ess-notifications'] })
    },
  })
}

export function useApprovalInbox() {
  return useQuery({
    queryKey: ['ess-approvals'],
    queryFn: async () => {
      const { data } = await api.get<{ data: InboxItem[]; meta: { total: number } }>('/ess/approvals')
      return data.data
    },
  })
}

export type ProfileChange = {
  id: number
  employee_id: number
  changes: Record<string, string>
  status: 'pending' | 'approved' | 'rejected'
  note: string | null
  employee: { id: number; employee_number: string; full_name: string } | null
}

export function useProfileChanges() {
  return useQuery({
    queryKey: ['ess-profile-changes'],
    queryFn: async () => {
      const { data } = await api.get<{ data: { data: ProfileChange[] } }>('/ess/profile-changes')
      return data.data.data
    },
  })
}

export function useSubmitProfileChange() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: Record<string, string>) => {
      const { data } = await api.post<{ data: ProfileChange }>('/ess/profile-changes', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['ess-profile-changes'] }),
  })
}

export function useMyProfilePhoto() {
  return useQuery({
    queryKey: ['ess-profile-photo'],
    queryFn: async () => {
      const { data } = await api.get<{ data: { full_name: string; photo_url: string | null } }>('/ess/profile-photo')
      return data.data
    },
  })
}

export function useUploadMyPhoto() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (file: File) => {
      const form = new FormData()
      form.append('photo', file)
      return (await api.post<{ data: { photo_url: string } }>('/ess/profile-photo', form)).data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['ess-profile-photo'] }),
  })
}

export function useActProfileChange() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, action }: { id: number; action: 'approve' | 'reject' }) => {
      const { data } = await api.post(`/ess/profile-changes/${id}/${action}`)
      return data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['ess-profile-changes'] }),
  })
}

/** Approve/reject an inbox item, routing to each module's existing endpoint. */
export function useActOnInboxItem() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ item, decision }: { item: InboxItem; decision: 'approve' | 'reject' }) => {
      // overtime & roster both use an /act endpoint with an approved|rejected decision.
      if (item.module === 'overtime' || item.module === 'roster') {
        return api.post(`${item.endpoint}/act`, { decision: decision === 'approve' ? 'approved' : 'rejected' })
      }
      return api.post(`${item.endpoint}/${decision}`)
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['ess-approvals'] })
      qc.invalidateQueries({ queryKey: ['ess-unread'] })
    },
  })
}
