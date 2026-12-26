import type { PaginationMeta } from '../../components/ui/Pagination'
import api, { type ApiResponse } from '../../lib/api'
import type { ActiveStatus, AuthUser, LoginResult } from './types'

export interface ListUsersParams {
  page: number
  per_page?: number
  search?: string
}

export const authApi = {
  login: (login: string, password: string) =>
    api.post<ApiResponse<LoginResult>>('/auth/login', {
      login,
      password,
      device_name: 'web',
    }),

  me: () => api.get<ApiResponse<AuthUser>>('/auth/me'),

  logout: () => api.post<ApiResponse<null>>('/auth/logout'),

  listUsers: (params: ListUsersParams, signal?: AbortSignal) =>
    api.get<ApiResponse<AuthUser[], PaginationMeta>>('/users', { params, signal }),

  updateUserStatus: (idUser: number, status: ActiveStatus) =>
    api.patch<ApiResponse<AuthUser>>(`/users/${idUser}/status`, { status }),
}
