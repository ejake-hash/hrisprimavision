import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { Item, ItemCategory, Supplier, Warehouse } from './types'

// ---- Warehouses ----
export function useWarehouses() {
  return useQuery({
    queryKey: ['warehouses'],
    queryFn: async () => (await api.get<{ data: Warehouse[] }>('/warehouse/warehouses')).data.data,
  })
}

export function useCreateWarehouse() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { code: string; name: string; location?: string | null; is_active?: boolean }) =>
      (await api.post<{ data: Warehouse }>('/warehouse/warehouses', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['warehouses'] }),
  })
}

export function useDeleteWarehouse() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/warehouse/warehouses/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['warehouses'] }),
  })
}

// ---- Categories ----
export function useItemCategories() {
  return useQuery({
    queryKey: ['item-categories'],
    queryFn: async () => (await api.get<{ data: ItemCategory[] }>('/warehouse/categories')).data.data,
  })
}

export function useCreateCategory() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { code: string; name: string }) =>
      (await api.post<{ data: ItemCategory }>('/warehouse/categories', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['item-categories'] }),
  })
}

export function useDeleteCategory() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/warehouse/categories/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['item-categories'] }),
  })
}

// ---- Items ----
export function useItems() {
  return useQuery({
    queryKey: ['warehouse-items'],
    queryFn: async () => (await api.get<{ data: Item[] }>('/warehouse/items')).data.data,
  })
}

export type CreateItemPayload = {
  code: string
  name: string
  unit: string
  min_stock: number
  type: 'consumable' | 'asset'
  item_category_id?: number | null
  is_active?: boolean
}

export function useCreateItem() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: CreateItemPayload) =>
      (await api.post<{ data: Item }>('/warehouse/items', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['warehouse-items'] }),
  })
}

export function useDeleteItem() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/warehouse/items/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['warehouse-items'] }),
  })
}

// ---- Suppliers ----
export function useSuppliers() {
  return useQuery({
    queryKey: ['suppliers'],
    queryFn: async () => (await api.get<{ data: Supplier[] }>('/warehouse/suppliers')).data.data,
  })
}

export function useCreateSupplier() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      code: string
      name: string
      contact?: string | null
      phone?: string | null
      address?: string | null
    }) => (await api.post<{ data: Supplier }>('/warehouse/suppliers', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['suppliers'] }),
  })
}

export function useDeleteSupplier() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/warehouse/suppliers/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['suppliers'] }),
  })
}
