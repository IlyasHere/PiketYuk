import axios from 'axios'
import { clearPreviews } from './previewCache.js'
import { shouldRetryRead } from './readRetryPolicy.js'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL?.trim() || '/api',
  withCredentials: true,
  headers: { Accept: 'application/json' },
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
  timeout: 25000,
})

const writeMethods = new Set(['post', 'put', 'patch', 'delete'])
const sessionEvents = new EventTarget()
let csrfReady = false
let csrfRequest
let sessionRecovery

export class ApiError extends Error {
  constructor(status, message, fields = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fields = fields
  }
}

export function onSessionExpired(listener) {
  sessionEvents.addEventListener('expired', listener)
  return () => sessionEvents.removeEventListener('expired', listener)
}

function hasCsrfCookie() {
  return document.cookie.split(';').some((cookie) => cookie.trimStart().startsWith('XSRF-TOKEN='))
}

function prepareCsrf(force = false) {
  if (csrfRequest) return csrfRequest
  if (!force && hasCsrfCookie()) {
    csrfReady = true
    return Promise.resolve()
  }

  csrfRequest = apiClient.get('/csrf-token', { skipSessionRecovery: true })
    .then(() => { csrfReady = true })
    .finally(() => { csrfRequest = undefined })

  return csrfRequest
}

function recoverSession() {
  if (!sessionRecovery) {
    csrfReady = false
    sessionRecovery = prepareCsrf(true)
      .then(() => apiClient.get('/me', { skipSessionRecovery: true }))
      .catch(() => {
        // Interceptor tetap menangani 401. Aksi tulis menunggu keputusan pengguna.
      })
      .finally(() => { sessionRecovery = undefined })
  }

  return sessionRecovery
}

apiClient.interceptors.request.use(async (config) => {
  if (writeMethods.has(config.method)) {
    config.timeout = 45000
    if (!csrfReady) await prepareCsrf()
  }

  return config
})

apiClient.interceptors.response.use((response) => {
  if (writeMethods.has(response.config.method)) {
    // Pergantian sesi membersihkan cache tanpa memuat ulang halaman akun lama.
    clearPreviews(!['/login', '/register', '/logout'].includes(response.config.url))
  }

  if (response.config.responseType === 'blob') {
    if (!/^image\/(jpeg|png)(;|$)/i.test(response.headers['content-type'] ?? '')) {
      throw new ApiError(response.status, 'Format respons foto tidak valid.')
    }

    return response.data
  }

  if (!response.data || !Object.hasOwn(response.data, 'data')) {
    throw new ApiError(response.status, 'Format respons API tidak valid.')
  }

  return response.data.data
}, async (error) => {
  if (axios.isCancel(error) || error instanceof ApiError) {
    throw error
  }

  if (shouldRetryRead(error.config, error)) {
    await new Promise((resolve) => globalThis.setTimeout(resolve, 350))
    if (!error.config.signal?.aborted) {
      return apiClient.request({ ...error.config, readRetried: true })
    }
  }

  const status = error.response?.status ?? null
  let body = error.response?.data
  if (error.config?.responseType === 'blob' && typeof body?.text === 'function') {
    try {
      body = JSON.parse(await body.text())
    } catch {
      body = null
    }
  }

  if (status === 401 || status === 403) clearPreviews()
  if (status === 401 && error.config?.notifySessionExpired !== false) {
    sessionEvents.dispatchEvent(new Event('expired'))
  }
  if (status === 419 && !error.config?.skipSessionRecovery) {
    await recoverSession()
    throw new ApiError(419, 'Token keamanan telah kedaluwarsa. Silakan kirim ulang jika sesi masih aktif.')
  }

  const defaults = {
    401: 'Sesi tidak aktif. Silakan masuk.',
    403: 'Anda tidak memiliki hak akses.',
    409: 'Data berbenturan dengan kondisi saat ini.',
    419: 'Token keamanan tidak valid.',
    422: 'Periksa kembali data yang diisi.',
  }
  const uncertainWrite = writeMethods.has(error.config?.method) && (!status || [502, 503, 504].includes(status))
  const fallback = uncertainWrite
    ? 'Respons penyimpanan belum diterima. Periksa data sebelum mengirim ulang agar tidak terjadi duplikasi.'
    : status ? defaults[status] ?? 'Permintaan gagal diproses.' : 'Koneksi ke server belum merespons. Silakan coba lagi.'
  const message = !uncertainWrite && typeof body?.message === 'string' ? body.message : fallback

  throw new ApiError(status, message, status === 422 ? body?.errors : undefined)
})

export default apiClient
