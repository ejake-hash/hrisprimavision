export type LeaveType = {
  id: number
  code: string
  name: string
  default_quota_days: number
  paid: boolean
  requires_approval: boolean
  active: boolean
}

export type LeaveBalance = {
  id: number
  employee_id: number
  leave_type_id: number
  year: number
  entitled: string
  taken: string
  pending: string
  available: string
  leave_type: { id: number; code: string; name: string; paid: boolean } | null
}

export type LeaveRequest = {
  id: number
  employee_id: number
  leave_type_id: number
  start_date: string
  end_date: string
  days: string
  reason: string | null
  status: 'pending' | 'approved' | 'rejected' | 'cancelled'
  decision_note: string | null
  employee: { id: number; employee_number: string; full_name: string } | null
  leave_type: { id: number; code: string; name: string; paid: boolean } | null
}

export type Paginated<T> = { data: T[]; meta?: unknown }
