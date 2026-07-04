import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type POStatus =
  | 'draft'
  | 'submitted'
  | 'approved'
  | 'rejected'
  | 'partially_received'
  | 'received'
  | 'cancelled'

type ItemRef = { id: number; code: string; name: string; unit: string }
type Ref = { id: number; code: string; name: string }

export type POLine = {
  id: number
  item_id: number
  quantity: string
  unit_price: string
  received_quantity: string
  subtotal: number
  item?: ItemRef
}

export type PurchaseOrder = {
  id: number
  po_number: string
  supplier_id: number
  warehouse_id: number
  status: POStatus
  order_date: string
  expected_date: string | null
  total_amount: string
  notes: string | null
  approval_note: string | null
  supplier?: Ref
  warehouse?: Ref
  lines?: POLine[]
  created_at: string
}

export type POLineInput = { item_id: number; quantity: number; unit_price: number }

export type POInput = {
  supplier_id: number
  warehouse_id: number
  order_date: string
  expected_date?: string | null
  notes?: string | null
  lines: POLineInput[]
}

export function usePurchaseOrders(status?: POStatus | '') {
  return useQuery({
    queryKey: ['purchase-orders', status ?? 'all'],
    queryFn: async () =>
      (await api.get<{ data: PurchaseOrder[] }>('/warehouse/purchase-orders', { params: status ? { status } : {} })).data
        .data,
  })
}

export function usePurchaseOrder(id: number | null) {
  return useQuery({
    queryKey: ['purchase-order', id],
    enabled: id != null,
    queryFn: async () => (await api.get<{ data: PurchaseOrder }>(`/warehouse/purchase-orders/${id}`)).data.data,
  })
}

function invalidatePO(qc: ReturnType<typeof useQueryClient>, id?: number) {
  qc.invalidateQueries({ queryKey: ['purchase-orders'] })
  if (id != null) qc.invalidateQueries({ queryKey: ['purchase-order', id] })
  qc.invalidateQueries({ queryKey: ['stock-levels'] })
  qc.invalidateQueries({ queryKey: ['stock-movements'] })
}

export function useCreatePO() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: POInput) =>
      (await api.post<{ data: PurchaseOrder }>('/warehouse/purchase-orders', payload)).data.data,
    onSuccess: () => invalidatePO(qc),
  })
}

export function useUpdatePO() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, ...payload }: POInput & { id: number }) =>
      (await api.put<{ data: PurchaseOrder }>(`/warehouse/purchase-orders/${id}`, payload)).data.data,
    onSuccess: (po) => invalidatePO(qc, po.id),
  })
}

export function useDeletePO() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/warehouse/purchase-orders/${id}`)
    },
    onSuccess: () => invalidatePO(qc),
  })
}

/** submit | approve | reject | cancel — a POST with an optional note. */
export function usePOAction(action: 'submit' | 'approve' | 'reject' | 'cancel') {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, note }: { id: number; note?: string }) =>
      (await api.post<{ data: PurchaseOrder }>(`/warehouse/purchase-orders/${id}/${action}`, note ? { note } : {})).data
        .data,
    onSuccess: (po) => invalidatePO(qc, po.id),
  })
}

export function useReceivePO() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, receipts }: { id: number; receipts: { line_id: number; quantity: number }[] }) =>
      (await api.post<{ data: PurchaseOrder }>(`/warehouse/purchase-orders/${id}/receive`, { receipts })).data.data,
    onSuccess: (po) => invalidatePO(qc, po.id),
  })
}
