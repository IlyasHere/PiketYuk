const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'UTC' })

export function formatTanggal(date) {
  return dateFormat.format(new Date(date))
}
