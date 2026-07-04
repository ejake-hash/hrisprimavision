export type Employee = {
  id: number
  employee_number: string
  full_name: string
  email: string | null
  phone: string | null
  department: { id: number; name: string } | null
  position: { id: number; title: string } | null
  manager_id: number | null
  employment_status: string | null
  status: string
  nik?: string
}

export type CursorPage<T> = {
  data: T[]
  meta?: {
    next_cursor?: string | null
    prev_cursor?: string | null
  }
}
