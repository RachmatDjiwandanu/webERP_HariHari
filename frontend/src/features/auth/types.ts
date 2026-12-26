export const USER_ROLES = ['Admin', 'Kasir', 'Staff Gudang', 'Staff Pembelian', 'Manajer'] as const

export type UserRole = (typeof USER_ROLES)[number]

export type ActiveStatus = 'aktif' | 'nonaktif'

export interface UserRoleSummary {
  id_role: number
  nama_role: UserRole
}

export interface AuthUser {
  id_user: number
  id_role: number
  nama_lengkap: string
  username: string
  email: string
  status: ActiveStatus
  role: UserRoleSummary
  created_at: string | null
}

export interface LoginResult {
  token: string
  token_type: string
  user: AuthUser
}
