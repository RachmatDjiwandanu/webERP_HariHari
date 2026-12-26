import axios from 'axios'
import { clearStoredToken, getStoredToken } from './auth-storage'

export interface ApiResponse<T, M = Record<string, unknown> | null> {
  data: T
  message: string
  meta: M
}

export interface ApiErrorPayload {
  message?: string
  errors?: Record<string, string[]>
}

export const AUTH_UNAUTHORIZED_EVENT = 'harihari:auth-unauthorized'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = getStoredToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (axios.isAxiosError(error) && error.response?.status === 401) {
      const url = error.config?.url ?? ''
      const handledByAuthFlow =
        url.includes('/auth/login') || url.includes('/auth/me') || url.includes('/auth/logout')

      if (!handledByAuthFlow) {
        clearStoredToken()
        window.dispatchEvent(new Event(AUTH_UNAUTHORIZED_EVENT))
      }
    }
    return Promise.reject(error)
  },
)

export function getApiErrorMessage(
  error: unknown,
  fallback = 'Terjadi kesalahan. Silakan coba lagi.',
): string {
  if (axios.isAxiosError(error)) {
    const payload = error.response?.data as ApiErrorPayload | undefined
    if (payload?.message) return payload.message
    if (error.code === 'ERR_NETWORK') {
      return 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.'
    }
  }
  return fallback
}

export function getApiFieldErrors(error: unknown): Record<string, string> {
  if (!axios.isAxiosError(error)) return {}

  const payload = error.response?.data as ApiErrorPayload | undefined
  const result: Record<string, string> = {}

  if (payload?.errors) {
    for (const [field, messages] of Object.entries(payload.errors)) {
      if (Array.isArray(messages) && messages.length > 0) {
        result[field] = messages[0]
      }
    }
  }

  return result
}

export function getApiStatus(error: unknown): number | null {
  return axios.isAxiosError(error) ? (error.response?.status ?? null) : null
}

export default api
