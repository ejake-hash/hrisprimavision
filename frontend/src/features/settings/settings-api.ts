import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'

import { api } from '@/lib/api'

/** Effective tenant settings (defaults + overrides) plus the platform defaults. */
export type SettingsPayload = {
  values: Record<string, unknown>
  defaults: Record<string, unknown>
}

export function useSettings() {
  return useQuery({
    queryKey: ['settings'],
    queryFn: async () => (await api.get<{ data: SettingsPayload }>('/settings')).data.data,
  })
}

export function useSaveSettings() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (settings: Record<string, unknown>) =>
      (await api.put<{ data: SettingsPayload }>('/settings', { settings })).data.data,
    onSuccess: (data) => {
      qc.setQueryData(['settings'], data)
      qc.invalidateQueries({ queryKey: ['settings'] })
    },
  })
}
