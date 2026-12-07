import { awalMinggu, geserTanggal } from './mingguPiket.js'

const periodFormat = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'long',
  year: 'numeric',
  timeZone: 'UTC',
})

export function formatPeriode(date) {
  const start = awalMinggu(date)
  const end = geserTanggal(start, 6)
  return periodFormat.formatRange(new Date(start), new Date(end))
}
