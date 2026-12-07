// Hanya request baca yang aman dicoba ulang otomatis. Aksi tulis tidak diulang.
export function shouldRetryRead(config, error) {
  if (!config || config.method !== 'get' || config.signal?.aborted || config.readRetried) return false
  return [502, 503, 504].includes(error.response?.status)
    || (!error.response && ['ERR_NETWORK', 'ECONNABORTED', 'ETIMEDOUT'].includes(error.code))
}
