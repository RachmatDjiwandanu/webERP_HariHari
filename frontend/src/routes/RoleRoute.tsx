import type { ReactNode } from 'react'
import { useAuth } from '../features/auth/auth-context'
import type { UserRole } from '../features/auth/types'
import { ForbiddenPage } from './ForbiddenPage'
import { hasRoleAccess } from './menu'

interface RoleRouteProps {
  allow: readonly UserRole[]
  children: ReactNode
}

export function RoleRoute({ allow, children }: RoleRouteProps) {
  const { user } = useAuth()

  if (!user) return null

  if (!hasRoleAccess(user.role.nama_role, allow)) {
    return <ForbiddenPage />
  }

  return <>{children}</>
}
