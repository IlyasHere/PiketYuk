import apiClient from './apiClient.js'

export function getCurrentUser(signal) {
  return apiClient.get('/me', { signal, notifySessionExpired: false })
}

export function login(credentials) {
  return apiClient.post('/login', credentials, { notifySessionExpired: false })
}

export function register(details) {
  return apiClient.post('/register', details, { notifySessionExpired: false })
}

export function logout() {
  return apiClient.post('/logout')
}
