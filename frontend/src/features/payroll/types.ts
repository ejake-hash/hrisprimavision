export type PayrollRunStatus =
  | 'draft'
  | 'calculating'
  | 'calculated'
  | 'approved'
  | 'paid'
  | 'locked'
  | 'failed'

export type PayrollRun = {
  id: number
  period_year: number
  period_month: number
  type: 'regular' | 'thr' | 'bonus'
  status: PayrollRunStatus
  pay_date: string | null
  employee_count: number
  totals: {
    gross: string
    deductions: string
    bpjs_employee: string
    bpjs_company: string
    pph21: string
    net: string
  }
  calculated_at: string | null
  approved_at: string | null
}

export type Payslip = {
  id: number
  payroll_run_id: number
  employee: { id: number; employee_number: string; full_name: string } | null
  ptkp_status: string | null
  ter_category: string | null
  gross: string
  taxable_gross: string
  bpjs_employee: string
  bpjs_company: string
  pph21: string
  other_deductions: string
  net: string
}

export type PayrollApproval = {
  id: number
  sequence: number
  stage: string
  permission: string
  status: 'pending' | 'approved' | 'rejected'
  acted_by: number | null
  acted_at: string | null
  note: string | null
  can_act: boolean
}

export type SalaryComponent = {
  id: number
  code: string
  name: string
  type: 'earning' | 'deduction'
  calc_type: string
  taxable: boolean
  is_bpjs_base: boolean
  proratable: boolean
  active: boolean
}

export type MinimumWage = {
  region_code: string
  region_name: string
  level: string
  amount: number
  effective_year: number
}

export type EmployeeSalaryAssignment = {
  id: number
  employee_id: number
  salary_component_id: number
  amount: string
  effective_date: string | null
  end_date: string | null
  component: { id: number; code: string; name: string; type: string } | null
}

export type EmployeeLoan = {
  id: number
  employee_id: number
  reference: string | null
  principal: string
  installment_amount: string
  tenor_months: number
  installments_paid: number
  remaining_balance: string
  status: 'pending' | 'approved' | 'active' | 'settled' | 'rejected'
  start_year: number
  start_month: number
  employee: { id: number; employee_number: string; full_name: string } | null
}

export type Paginated<T> = {
  data: T[]
  links?: unknown
  meta?: { current_page?: number; last_page?: number; total?: number }
}
