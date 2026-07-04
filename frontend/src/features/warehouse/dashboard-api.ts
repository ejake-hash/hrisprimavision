import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { MovementType } from './stock-api'

export type WarehouseOverview = {
  summary: {
    total_items: number
    total_warehouses: number
    inventory_value: number
    low_stock_count: number
    pending_purchase_orders: number
    pending_requests: number
  }
  low_stock: {
    id: number
    code: string
    name: string
    unit: string
    on_hand: number
    min_stock: number
    shortfall: number
  }[]
  top_value: {
    id: number
    code: string
    name: string
    unit: string
    on_hand: number
    avg_cost: number
    value: number
  }[]
}

export type MutationReport = {
  from: string
  to: string
  by_type: Record<MovementType, { quantity: number; count: number }>
  recent: {
    id: number
    type: MovementType
    quantity: number
    moved_at: string
    note: string | null
    item: { code: string; name: string; unit: string } | null
    warehouse: { code: string; name: string } | null
  }[]
}

export function useWarehouseOverview() {
  return useQuery({
    queryKey: ['warehouse-overview'],
    queryFn: async () => (await api.get<WarehouseOverview>('/warehouse/dashboard')).data,
  })
}

export function useWarehouseMutations(from?: string, to?: string) {
  return useQuery({
    queryKey: ['warehouse-mutations', from ?? 'm', to ?? 'm'],
    queryFn: async () => {
      const params: Record<string, string> = {}
      if (from) params.from = from
      if (to) params.to = to
      return (await api.get<MutationReport>('/warehouse/mutations', { params })).data
    },
  })
}
