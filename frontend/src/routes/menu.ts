import type { ComponentType } from 'react'
import {
  IconCrm,
  IconDashboard,
  IconInventory,
  IconPos,
  IconReport,
  IconScm,
  IconTrade,
  IconUsers,
  type IconProps,
} from '../components/ui/icons'
import type { AuthUser, UserRole } from '../features/auth/types'

export type MenuGroup = 'Operasional' | 'Analitik' | 'Administrasi'

export interface MenuItem {
  path: string
  label: string
  icon: ComponentType<IconProps>
  roles: UserRole[]
  group: MenuGroup
}

export const MENU_GROUPS: MenuGroup[] = ['Operasional', 'Analitik', 'Administrasi']

/**
 * Role-to-menu matrix from ARCHITECTURE.md §5 (plus "Pengguna" for Auth administration).
 * Order and labels follow the WebERP Swalayan Hari Hari prototype sidebar.
 */
export const MENU_ITEMS: MenuItem[] = [
  {
    path: '/dashboard',
    label: 'Dashboard',
    icon: IconDashboard,
    roles: ['Admin', 'Staff Gudang', 'Staff Pembelian', 'Manajer'],
    group: 'Operasional',
  },
  {
    path: '/jual-beli',
    label: 'Jual Beli',
    icon: IconTrade,
    roles: ['Admin', 'Staff Gudang', 'Manajer'],
    group: 'Operasional',
  },
  {
    path: '/inventaris',
    label: 'Inventaris',
    icon: IconInventory,
    roles: ['Admin', 'Staff Gudang', 'Staff Pembelian', 'Manajer'],
    group: 'Operasional',
  },
  {
    path: '/crm',
    label: 'CRM Pelanggan',
    icon: IconCrm,
    roles: ['Admin', 'Kasir', 'Manajer'],
    group: 'Operasional',
  },
  {
    path: '/scm',
    label: 'SCM & Supplier',
    icon: IconScm,
    roles: ['Admin', 'Staff Gudang', 'Staff Pembelian', 'Manajer'],
    group: 'Operasional',
  },
  {
    path: '/pos',
    label: 'Kasir (POS)',
    icon: IconPos,
    roles: ['Admin', 'Kasir'],
    group: 'Operasional',
  },
  {
    path: '/laporan',
    label: 'Laporan',
    icon: IconReport,
    roles: ['Admin', 'Staff Gudang', 'Staff Pembelian', 'Manajer'],
    group: 'Analitik',
  },
  {
    path: '/pengguna',
    label: 'Pengguna',
    icon: IconUsers,
    roles: ['Admin'],
    group: 'Administrasi',
  },
]

export function hasRoleAccess(
  roleName: string | null | undefined,
  roles: readonly UserRole[],
): boolean {
  if (!roleName) return false
  return (roles as readonly string[]).includes(roleName)
}

export function getMenuForRole(roleName: string | null | undefined): MenuItem[] {
  return MENU_ITEMS.filter((item) => hasRoleAccess(roleName, item.roles))
}

export function getMenuGroupsForRole(
  roleName: string | null | undefined,
): Array<{ group: MenuGroup; items: MenuItem[] }> {
  const items = getMenuForRole(roleName)

  return MENU_GROUPS.map((group) => ({
    group,
    items: items.filter((item) => item.group === group),
  })).filter((entry) => entry.items.length > 0)
}

export function getMenuItemByPath(path: string): MenuItem | undefined {
  return MENU_ITEMS.find((item) => item.path === path)
}

export function getRolesForPath(path: string): UserRole[] {
  return getMenuItemByPath(path)?.roles ?? []
}

export function getDefaultLandingPath(user: Pick<AuthUser, 'role'> | null | undefined): string {
  if (user?.role.nama_role === 'Kasir') return '/pos'
  return '/dashboard'
}

/**
 * Return the requested path when the signed-in role may open it, otherwise the role's landing page.
 */
export function resolveLandingPath(
  user: Pick<AuthUser, 'role'> | null | undefined,
  requestedPath: string | null | undefined,
): string {
  if (!user) return '/login'

  if (requestedPath) {
    const item = getMenuItemByPath(requestedPath)
    if (item && hasRoleAccess(user.role.nama_role, item.roles)) {
      return item.path
    }
  }

  return getDefaultLandingPath(user)
}
