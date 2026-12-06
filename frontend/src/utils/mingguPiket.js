const jakartaDate = new Intl.DateTimeFormat('id-ID', {
  timeZone: 'Asia/Jakarta',
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
})

export const tanggalMinimum = '0001-01-01'
export const tanggalMaksimum = '9999-12-31'

export function tanggalJakarta(now = new Date()) {
  const parts = Object.fromEntries(jakartaDate.formatToParts(now).map(({ type, value }) => [type, value]))
  return `${parts.year}-${parts.month}-${parts.day}`
}

export function geserTanggal(date, days) {
  // Hitung tanggal kalender dalam UTC setelah tanggal lokal Jakarta ditentukan.
  const calendarDate = new Date(`${date}T00:00:00Z`)
  calendarDate.setUTCDate(calendarDate.getUTCDate() + days)
  if (calendarDate.getUTCFullYear() < 1) return tanggalMinimum
  if (calendarDate.getUTCFullYear() > 9999) return tanggalMaksimum
  return calendarDate.toISOString().split('T')[0]
}

export function awalMinggu(date) {
  const day = new Date(`${date}T00:00:00Z`).getUTCDay()
  return geserTanggal(date, -((day + 6) % 7))
}

export function geserBulan(date, months) {
  const calendarDate = new Date(`${date}T00:00:00Z`)
  const day = calendarDate.getUTCDate()
  calendarDate.setUTCMonth(calendarDate.getUTCMonth() + months, 1)
  if (calendarDate.getUTCFullYear() < 1) return tanggalMinimum
  if (calendarDate.getUTCFullYear() > 9999) return tanggalMaksimum

  const last = new Date(calendarDate)
  last.setUTCMonth(last.getUTCMonth() + 1, 0)
  calendarDate.setUTCDate(Math.min(day, last.getUTCDate()))
  return calendarDate.toISOString().split('T')[0]
}
