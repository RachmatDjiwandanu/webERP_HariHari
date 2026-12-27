import { Navigate, Route, Routes } from 'react-router-dom'
import { FullPageLoader } from '../components/ui/Spinner'
import { useAuth } from '../features/auth/auth-context'
import { LoginPage } from '../features/auth/LoginPage'
import { UsersPage } from '../features/auth/UsersPage'
import { CrmPage } from '../features/crm/CrmPage'
import { DashboardPage } from '../features/dashboard/DashboardPage'
import { InventarisPage } from '../features/inventaris/InventarisPage'
import { JualBeliPage } from '../features/jual-beli/JualBeliPage'
import { LaporanPage } from '../features/laporan/LaporanPage'
import { PosPage } from '../features/pos/PosPage'
import { ScmPage } from '../features/scm/ScmPage'
import { SuppliersPage } from '../features/scm/SuppliersPage'
import { SidebarLayout } from '../layouts/SidebarLayout'
import { ForbiddenPage } from './ForbiddenPage'
import { getDefaultLandingPath, getRolesForPath } from './menu'
import { NotFoundPage } from './NotFoundPage'
import { RequireAuth } from './RequireAuth'
import { RoleRoute } from './RoleRoute'

function HomeRedirect() {
  const { user } = useAuth()
  return <Navigate to={getDefaultLandingPath(user)} replace />
}

export function AppRoutes() {
  const { initializing } = useAuth()

  if (initializing) {
    return <FullPageLoader label="Memeriksa sesi Anda…" />
  }

  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />

      <Route element={<RequireAuth />}>
        <Route element={<SidebarLayout />}>
          <Route index element={<HomeRedirect />} />
          <Route
            path="dashboard"
            element={
              <RoleRoute allow={getRolesForPath('/dashboard')}>
                <DashboardPage />
              </RoleRoute>
            }
          />
          <Route
            path="pos"
            element={
              <RoleRoute allow={getRolesForPath('/pos')}>
                <PosPage />
              </RoleRoute>
            }
          />
          <Route
            path="jual-beli"
            element={
              <RoleRoute allow={getRolesForPath('/jual-beli')}>
                <JualBeliPage />
              </RoleRoute>
            }
          />
          <Route
            path="inventaris"
            element={
              <RoleRoute allow={getRolesForPath('/inventaris')}>
                <InventarisPage />
              </RoleRoute>
            }
          />
          <Route
            path="crm"
            element={
              <RoleRoute allow={getRolesForPath('/crm')}>
                <CrmPage />
              </RoleRoute>
            }
          />
          <Route
            path="scm"
            element={
              <RoleRoute allow={getRolesForPath('/scm')}>
                <ScmPage section="overview" />
              </RoleRoute>
            }
          />
          <Route
            path="scm/suppliers"
            element={
              <RoleRoute allow={getRolesForPath('/scm/suppliers')}>
                <SuppliersPage />
              </RoleRoute>
            }
          />
          <Route
            path="scm/orders"
            element={
              <RoleRoute allow={getRolesForPath('/scm/orders')}>
                <ScmPage section="orders" />
              </RoleRoute>
            }
          />
          <Route
            path="scm/status"
            element={
              <RoleRoute allow={getRolesForPath('/scm/status')}>
                <ScmPage section="status" />
              </RoleRoute>
            }
          />
          <Route
            path="scm/receiving"
            element={
              <RoleRoute allow={getRolesForPath('/scm/receiving')}>
                <ScmPage section="receiving" />
              </RoleRoute>
            }
          />
          <Route
            path="scm/history"
            element={
              <RoleRoute allow={getRolesForPath('/scm/history')}>
                <ScmPage section="history" />
              </RoleRoute>
            }
          />
          <Route
            path="laporan"
            element={
              <RoleRoute allow={getRolesForPath('/laporan')}>
                <LaporanPage />
              </RoleRoute>
            }
          />
          <Route
            path="pengguna"
            element={
              <RoleRoute allow={getRolesForPath('/pengguna')}>
                <UsersPage />
              </RoleRoute>
            }
          />
          <Route path="403" element={<ForbiddenPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Route>
    </Routes>
  )
}
