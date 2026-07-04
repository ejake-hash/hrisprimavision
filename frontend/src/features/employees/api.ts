import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { CursorPage, Employee } from './types'

export function useEmployees(cursor: string | null) {
  return useQuery({
    queryKey: ['employees', cursor ?? 'first'],
    queryFn: async () => {
      const { data } = await api.get<CursorPage<Employee>>('/employees', {
        params: cursor ? { cursor } : {},
      })
      return data
    },
    placeholderData: keepPreviousData,
  })
}
