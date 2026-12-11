import apiClient from './apiClient.js'

export const tugasService = {
  list: (signal) => apiClient.get('/tugas', { signal }),
  detail: (id) => apiClient.get(`/tugas/${id}`),
  create: (data) => apiClient.post('/tugas', data),
  update: (id, data) => apiClient.put(`/tugas/${id}`, data),
  remove: (id) => apiClient.delete(`/tugas/${id}`),
}
