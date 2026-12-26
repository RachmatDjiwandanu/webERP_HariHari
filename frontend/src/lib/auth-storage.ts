const TOKEN_KEY = 'token'
const USER_KEY = 'auth_user'

export function getStoredToken(): string | null {
  try {
    return window.localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setStoredToken(token: string): void {
  try {
    window.localStorage.setItem(TOKEN_KEY, token)
  } catch {
    // Storage can be unavailable in restricted browser modes; the session then lasts for this tab only.
  }
}

export function clearStoredToken(): void {
  try {
    window.localStorage.removeItem(TOKEN_KEY)
  } catch {
    // Ignore storage access errors.
  }
}

export function getCachedUser<T>(): T | null {
  try {
    const raw = window.localStorage.getItem(USER_KEY)
    if (!raw) return null
    return JSON.parse(raw) as T
  } catch {
    try {
      window.localStorage.removeItem(USER_KEY)
    } catch {
      // Ignore storage access errors.
    }
    return null
  }
}

export function setCachedUser(user: unknown): void {
  try {
    window.localStorage.setItem(USER_KEY, JSON.stringify(user))
  } catch {
    // Ignore storage access errors.
  }
}

export function clearAuthStorage(): void {
  clearStoredToken()
  try {
    window.localStorage.removeItem(USER_KEY)
  } catch {
    // Ignore storage access errors.
  }
}
