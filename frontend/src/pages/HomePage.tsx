import { useIsStaff } from '@/lib/role'
import { DashboardPage } from '@/pages/DashboardPage'
import { StaffHomePage } from '@/features/ess/StaffHomePage'

/** Role-aware landing: plain staff get the mobile ESS home; office users get the admin dashboard. */
export function HomePage() {
  const isStaff = useIsStaff()
  return isStaff ? <StaffHomePage /> : <DashboardPage />
}
