import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import type { CursorPage, Employee } from './types'

/** Server-side search + column filters for the employee list. */
export type EmployeeFilters = {
  search?: string
  department_id?: number | string
  position_id?: number | string
  branch_id?: number | string
  status?: string
  employment_status?: string
}

/** Drop empty/undefined filter values so they don't hit the API as blank query params. */
function filterParams(filters?: EmployeeFilters): Record<string, string | number> {
  const out: Record<string, string | number> = {}
  for (const [k, v] of Object.entries(filters ?? {})) {
    if (v !== undefined && v !== null && v !== '') out[k] = v
  }
  return out
}

export function useEmployees(cursor: string | null, filters?: EmployeeFilters) {
  const params = filterParams(filters)
  return useQuery({
    queryKey: ['employees', { cursor: cursor ?? 'first', ...params }],
    queryFn: async () => {
      const { data } = await api.get<CursorPage<Employee>>('/employees', {
        params: { ...(cursor ? { cursor } : {}), ...params },
      })
      return data
    },
    placeholderData: keepPreviousData,
  })
}

/** Full, unpaginated employee list for pickers/selects. */
export function useAllEmployees() {
  return useQuery({
    queryKey: ['employees', 'all'],
    queryFn: async () =>
      (await api.get<{ data: Employee[] }>('/employees', { params: { all: 1 } })).data.data,
  })
}

/** Payload for creating an employee — mirrors StoreEmployeeRequest (only required fields are non-optional). */
export type EmployeeInput = {
  employee_number: string
  full_name: string
  join_date: string
  gender?: 'M' | 'F' | null
  birth_place?: string | null
  birth_date?: string | null
  marital_status?: string | null
  religion?: string | null
  email?: string | null
  phone?: string | null
  address?: string | null
  nik?: string | null
  npwp?: string | null
  ptkp_status?: string | null
  employment_status?: string | null
  status?: string | null
  branch_id?: number | null
  department_id?: number | null
  position_id?: number | null
  manager_id?: number | null
  /** Tenant-defined attributes (alma mater, social handles, …). */
  custom_fields?: Record<string, string>
}

export function useCreateEmployee() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: EmployeeInput) =>
      (await api.post<{ data: Employee }>('/employees', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['employees'] }),
  })
}

/** Upload/replace an employee's profile photo (multipart). */
export function useUploadEmployeePhoto() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, file }: { id: number; file: File }) => {
      const form = new FormData()
      form.append('photo', file)
      return (await api.post<{ data: Employee }>(`/employees/${id}/photo`, form)).data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['employees'] }),
  })
}

/** Result of a bulk CSV import. */
export type ImportResult = {
  created: number
  failed: number
  errors: { row: number; messages: string[] }[]
}

export function useImportEmployees() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (file: File) => {
      const form = new FormData()
      form.append('file', file)
      // Let the browser set the multipart boundary — don't force a Content-Type.
      const { data } = await api.post<ImportResult>('/employees/import', form)
      return data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['employees'] }),
  })
}

/** Fetch a file endpoint (Bearer token attached manually) and trigger a browser download. */
async function downloadFile(path: string, filename: string) {
  const { token } = useAuthStore.getState()
  const base = import.meta.env.VITE_API_URL ?? 'http://localhost:8001/api/v1'
  const res = await fetch(`${base}${path}`, {
    headers: { Authorization: `Bearer ${token}` },
  })
  const blob = await res.blob()
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  a.click()
  URL.revokeObjectURL(url)
}

/** Download the blank import template as Excel (.xlsx). */
export function downloadEmployeeTemplate() {
  return downloadFile('/employees/import/template?format=xlsx', 'template-karyawan.xlsx')
}

/** Download the current (filtered) employee list as Excel (.xlsx). */
export function downloadEmployeesExport(filters?: EmployeeFilters) {
  const qs = new URLSearchParams(
    filterParams(filters) as Record<string, string>,
  ).toString()
  return downloadFile(
    `/employees/export?format=xlsx${qs ? `&${qs}` : ''}`,
    `karyawan-${new Date().toISOString().slice(0, 10)}.xlsx`,
  )
}
