import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { AUTH_UNAUTHORIZED_EVENT, getApiStatus } from '../../lib/api'
import {
  clearAuthStorage,
  getCachedUser,
  getStoredToken,
  setCachedUser,
  setStoredToken,
} from '../../lib/auth-storage'
import { authApi } from './api'
import { AuthContext, type AuthContextValue } from './auth-context'
import type { AuthUser } from './types'

interface AuthState {
  user: AuthUser | null
  initializing: boolean
  sessionExpired: boolean
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [authState, setAuthState] = useState<AuthState>(() => {
    const hasToken = Boolean(getStoredToken())
    return {
      user: hasToken ? getCachedUser<AuthUser>() : null,
      initializing: hasToken,
      sessionExpired: false,
    }
  })

  // Verify the stored token once on boot so revoked sessions and deactivated accounts are dropped.
  useEffect(() => {
    if (!getStoredToken()) {
      clearAuthStorage()
      return
    }

    let cancelled = false

    authApi
      .me()
      .then((response) => {
        if (cancelled) return
        const nextUser = response.data.data
        setCachedUser(nextUser)
        setAuthState({ user: nextUser, initializing: false, sessionExpired: false })
      })
      .catch((error: unknown) => {
        if (cancelled) return
        const status = getApiStatus(error)

        if (status === 401) {
          clearAuthStorage()
          setAuthState({ user: null, initializing: false, sessionExpired: true })
          return
        }

        if (status === 403) {
          clearAuthStorage()
          setAuthState({ user: null, initializing: false, sessionExpired: false })
          return
        }

        // Network hiccups keep the cached session so the user can retry when the server is back.
        setAuthState((previous) => ({ ...previous, initializing: false }))
      })

    return () => {
      cancelled = true
    }
  }, [])

  useEffect(() => {
    const handleUnauthorized = () => {
      clearAuthStorage()
      setAuthState((previous) => ({ ...previous, user: null, sessionExpired: true }))
    }

    window.addEventListener(AUTH_UNAUTHORIZED_EVENT, handleUnauthorized)
    return () => window.removeEventListener(AUTH_UNAUTHORIZED_EVENT, handleUnauthorized)
  }, [])

  const signIn = useCallback(async (login: string, password: string) => {
    const response = await authApi.login(login, password)
    const { token, user: nextUser } = response.data.data

    setStoredToken(token)
    setCachedUser(nextUser)
    setAuthState({ user: nextUser, initializing: false, sessionExpired: false })

    return nextUser
  }, [])

  const signOut = useCallback(async () => {
    try {
      if (getStoredToken()) {
        await authApi.logout()
      }
    } catch {
      // The local session is cleared even when the server cannot be reached.
    } finally {
      clearAuthStorage()
      setAuthState({ user: null, initializing: false, sessionExpired: false })
    }
  }, [])

  const value = useMemo<AuthContextValue>(
    () => ({
      user: authState.user,
      initializing: authState.initializing,
      isAuthenticated: authState.user !== null,
      sessionExpired: authState.sessionExpired,
      signIn,
      signOut,
    }),
    [authState, signIn, signOut],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
