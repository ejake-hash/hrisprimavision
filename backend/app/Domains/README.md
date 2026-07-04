# Domain Modules

Backend code is organized by **business domain** (PRD §8.5) rather than by
technical layer. Each domain is self-contained:

```
app/Domains/<Domain>/
├── Models/        # Eloquent models (ber-tenant_id, global scope + RLS)
├── Services/      # Business logic (e.g. PayrollCalculator)
├── Actions/       # Single-purpose invokable use-cases
├── Policies/      # Authorization (RBAC + data scoping)
└── Http/
    ├── Controllers/
    ├── Requests/  # FormRequest validation
    └── Resources/ # API JSON resources
```

Namespace: `App\Domains\<Domain>\...` (PSR-4 `App\` → `app/`, so no autoload
changes needed).

## Domains

| Domain | Cakupan |
|---|---|
| **Core** | employees, org structure, contracts, documents, audit |
| **Payroll** | payroll engine, BPJS, PPh 21 TER, slips, THR, loans/kasbon |
| **Attendance** | GPS attendance, overtime, timesheet, shifts |
| **Leave** | leave requests, balances, approval workflow |
| **Reimbursement** | claims, categories, cash advance |
| **Recruitment** | ATS (Fase 2) |
| **Performance** | goals/OKR, review cycles (Fase 2/3) |
| **Learning** | LMS (Fase 3) |
| **Reporting** | dashboards, SIPP, PPh 21 / Coretax exports |
| **Integration** | connectors (BPJS SIPP, Coretax, bank, WhatsApp/email) |
| **Tenancy** | multi-tenant context, RLS, tenant/branch/plan/subscription |
| **Identity** | users, roles, permissions (RBAC) |

The **payroll engine** lives in `Payroll/Services` as `PayrollCalculator`, with
strategies (`BpjsCalculator`, `Pph21TerCalculator`, `OvertimeCalculator`) that
read effective-dated reference tables (`bpjs_parameters`, `tax_ter_brackets`, …).
