import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import { onSessionExpired } from '../services/apiClient.js'
import * as authService from '../services/authService.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [checkingSession, setCheckingSession] = useState(true)
  const [sessionError, setSessionError] = useState(null)

  const refreshSession = useCallback(async (signal) => {
    setCheckingSession(true)
    setSessionError(null)
    try {
      const account = await authService.getCurrentUser(signal)
      if (!signal?.aborted) {
        setUser(account)
      }
    } catch (error) {
      if (!signal?.aborted) {
        setUser(null)
        if (error.status !== 401) {
          setSessionError(error)
        }
      }
    } finally {
      if (!signal?.aborted) {
        setCheckingSession(false)
      }
    }
  }, [])

  useEffect(() => {
    const controller = new AbortController()
    const unsubscribe = onSessionExpired(() => setUser(null))
    globalThis.queueMicrotask(() => {
      if (!controller.signal.aborted) refreshSession(controller.signal)
    })

    return () => {
      controller.abort()
      unsubscribe()
    }
  }, [refreshSession])

  async function login(credentials) {
    const account = await authService.login(credentials)
    setUser(account)
    return account
  }

  async function logout() {
    await authService.logout()
    setUser(null)
  }

  return (
    <AuthContext.Provider value={{
      user, checkingSession, sessionError, refreshSession, login, register: authService.register, logout,
    }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) {
    throw new Error('useAuth harus dipakai di dalam AuthProvider.')
  }

  return context
}
