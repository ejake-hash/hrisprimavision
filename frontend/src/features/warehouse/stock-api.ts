import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

type ItemRef = { id: number; code: string; name: string; unit: string }
type WhRef = { id: number; code: string; name: string }

export type StockLevel = {
  id: number
  item_id: number
  warehouse_id: number
  quantity: string
  item?: ItemRef
  warehouse?: WhRef
}

export type MovementType = 'in' | 'out' | 'transfer' | 'adjust'

export type StockMovement = {
  id: number
  item_id: number
  warehouse_id: number
  type: MovementType
  quantity: string
  note: string | null
  moved_at: string
  item?: ItemRef
  warehouse?: WhRef
}

export function useStockLevels(warehouseId?: number | null) {
  return useQuery({
    queryKey: ['stock-levels', warehouseId ?? 'all'],
    queryFn: async () =>
      (await api.get<{ data: StockLevel[] }>('/warehouse/stock', { params: warehouseId ? { warehouse_id: warehouseId } : {} })).data.data,
  })
}

export function useStockMovements(itemId?: number | null, warehouseId?: number | null) {
  return useQuery({
    queryKey: ['stock-movements', itemId ?? 'all', warehouseId ?? 'all'],
    queryFn: async () => {
      const params: Record<string, number> = {}
      if (itemId) params.item_id = itemId
      if (warehouseId) params.warehouse_id = warehouseId
      return (await api.get<{ data: StockMovement[] }>('/warehouse/stock/movements', { params })).data.data
    },
  })
}

function invalidateStock(qc: ReturnType<typeof useQueryClient>) {
  qc.invalidateQueries({ queryKey: ['stock-levels'] })
  qc.invalidateQueries({ queryKey: ['stock-movements'] })
}

export function useStoreMovement() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { item_id: number; warehouse_id: number; type: 'in' | 'out'; quantity: number; note?: string | null }) =>
      (await api.post('/warehouse/stock/movements', payload)).data,
    onSuccess: () => invalidateStock(qc),
  })
}

export function useTransferStock() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      item_id: number
      from_warehouse_id: number
      to_warehouse_id: number
      quantity: number
      note?: string | null
    }) => (await api.post('/warehouse/stock/transfer', payload)).data,
    onSuccess: () => invalidateStock(qc),
  })
}

export function useOpname() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { item_id: number; warehouse_id: number; counted_quantity: number; note?: string | null }) =>
      (await api.post('/warehouse/stock/opname', payload)).data,
    onSuccess: () => invalidateStock(qc),
  })
}
