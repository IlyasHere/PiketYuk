import apiClient from './apiClient.js'

export function getDashboard(signal) {
  return apiClient.get('/dashboard', { signal })
}
