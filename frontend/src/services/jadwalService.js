import apiClient from './apiClient.js'

export const jadwalService = {
  list: (signal) => apiClient.get('/jadwal', { signal }),
  detail: (id) => apiClient.get(`/jadwal/${id}`),
  create: (data) => apiClient.post('/jadwal', data),
  update: (id, data) => apiClient.put(`/jadwal/${id}`, data),
  remove: (id) => apiClient.delete(`/jadwal/${id}`),
  updateStatus: (id, status) => apiClient.patch(`/jadwal/${id}/status`, { status_pengerjaan: status }),
  uploadEvidence: (id, photo) => {
    const data = new FormData()
    data.append('bukti_foto', photo)
    return apiClient.post(`/jadwal/${id}/bukti`, data)
  },
  getEvidence: (id, signal) => apiClient.get(`/jadwal/${id}/bukti`, { responseType: 'blob', signal }),
  verifyEvidence: (id, keputusan, versiBukti, catatanVerifikasi) => apiClient.patch(`/jadwal/${id}/verifikasi`, {
    keputusan,
    versi_bukti: versiBukti,
    catatan_verifikasi: catatanVerifikasi,
  }),
}
