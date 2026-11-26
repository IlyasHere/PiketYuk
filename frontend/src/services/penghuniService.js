import apiClient from './apiClient.js'

export const penghuniService = {
  list: (signal) => apiClient.get('/penghuni', { signal }),
  detail: (id, signal) => apiClient.get(`/penghuni/${id}`, { signal }),
  create: (data) => apiClient.post('/penghuni', data),
  update: (id, data) => apiClient.put(`/penghuni/${id}`, data),
  remove: (id) => apiClient.delete(`/penghuni/${id}`),
  issueRegistrationCode: (id) => apiClient.post(`/penghuni/${id}/kode-registrasi`),
}
