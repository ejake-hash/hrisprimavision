import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type IRStatus =
  | 'draft'
  | 'submitted'
  | 'approved'
  | 'partially_issued'
  | 'issued'
  | 'rejected'
  | 'cancelled'

type ItemRef = { id: number; code: string; name: string; unit: string }
type Ref = { id: number; code: string; name: string }

export type IRLine = {
  id: number
  item_id: number
  quantity: string
  issued_quantity: string
  item?: ItemRef
}

export type ItemRequest = {
  id: number
  request_number: string
  warehouse_id: number
  requester_id: number
  requester_name: string
  status: IRStatus
  needed_date: string | null
  purpose: string | null
  approval_note: string | null
  warehouse?: Ref
  lines?: IRLine[]
  created_at: string
}

export type IRInput = {
  warehouse_id: number
  needed_date?: string | null
  purpose?: string | null
  lines: { item_id: number; quantity: number }[]
}

export type LookupData = {
  items: ItemRef[]
  warehouses: Ref[]
}

export function useWarehouseLookup() {
  return useQuery({
    queryKey: ['warehouse-lookup'],
    queryFn: async () => (await api.get<LookupData>('/warehouse/lookup')).data,
  })
}

export function useItemRequests(status?: IRStatus | '') {
  return useQuery({
    queryKey: ['item-requests', status ?? 'all'],
    queryFn: async () =>
      (await api.get<{ data: ItemRequest[] }>('/warehouse/item-requests', { params: status ? { status } : {} })).data
        .data,
  })
}

export function useItemRequest(id: number | null) {
  return useQuery({
    queryKey: ['item-request', id],
    enabled: id != null,
    queryFn: async () => (await api.get<{ data: ItemRequest }>(`/warehouse/item-requests/${id}`)).data.data,
  })
}

function invalidate(qc: ReturnType<typeof useQueryClient>, id?: number) {
  qc.invalidateQueries({ queryKey: ['item-requests'] })
  if (id != null) qc.invalidateQueries({ queryKey: ['item-request', id] })
  qc.invalidateQueries({ queryKey: ['stock-levels'] })
  qc.invalidateQueries({ queryKey: ['stock-movements'] })
}

export function useCreateItemRequest() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: IRInput) =>
      (await api.post<{ data: ItemRequest }>('/warehouse/item-requests', payload)).data.data,
    onSuccess: () => invalidate(qc),
  })
}

export function useDeleteItemRequest() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/warehouse/item-requests/${id}`)
    },
    onSuccess: () => invalidate(qc),
  })
}

/** submit | approve | reject | cancel — a POST with an optional note. */
export function useIRAction(action: 'submit' | 'approve' | 'reject' | 'cancel') {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, note }: { id: number; note?: string }) =>
      (await api.post<{ data: ItemRequest }>(`/warehouse/item-requests/${id}/${action}`, note ? { note } : {})).data
        .data,
    onSuccess: (ir) => invalidate(qc, ir.id),
  })
}

export function useIssueItemRequest() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, issues }: { id: number; issues: { line_id: number; quantity: number }[] }) =>
      (await api.post<{ data: ItemRequest }>(`/warehouse/item-requests/${id}/issue`, { issues })).data.data,
    onSuccess: (ir) => invalidate(qc, ir.id),
  })
}
