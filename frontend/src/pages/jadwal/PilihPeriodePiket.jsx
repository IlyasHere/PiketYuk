import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react'
import { useEffect, useId, useRef, useState } from 'react'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import { formatPeriode } from '../../utils/formatTanggal.js'
import { awalMinggu, geserBulan, geserTanggal, tanggalJakarta, tanggalMaksimum, tanggalMinimum } from '../../utils/mingguPiket.js'

const dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
const dayOffsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }
const monthFormat = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' })
const dayFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full', timeZone: 'UTC' })

function mingguDalamBulan(first) {
  const next = geserBulan(first, 1)
  const last = next === tanggalMaksimum ? next : geserTanggal(next, -1)
  const start = awalMinggu(first)
  const end = awalMinggu(last)
  return Array.from({ length: 6 }, (_, index) => geserTanggal(start, index * 7))
    .filter((week) => week <= end)
}

export default function PilihPeriodePiket({ value, label = 'Periode Piket', name, error, disabled, onChange }) {
  const popoverId = useId()
  const anchorName = `--periode-${popoverId.replace(/[^a-zA-Z0-9_-]/g, '')}`
  const trigger = useRef(null)
  const popover = useRef(null)
  const focusedDay = useRef(null)
  const focusOnRender = useRef(false)
  const [open, setOpen] = useState(false)
  const [cursor, setCursor] = useState(value)
  const month = `${cursor.slice(0, 7)}-01`
  const monthKey = month.slice(0, 7)
  const today = tanggalJakarta()
  const range = formatPeriode(value)

  useEffect(() => {
    if (open && focusOnRender.current) {
      focusedDay.current?.focus()
      focusOnRender.current = false
    }
  }, [open, cursor])

  function toggle(event) {
    const opening = event.newState === 'open'
    setOpen(opening)
    if (opening) {
      focusOnRender.current = true
      setCursor(value)
    }
  }

  function close() {
    popover.current.hidePopover()
    trigger.current.focus()
  }

  function select(date) {
    close()
    onChange(awalMinggu(date))
  }

  function navigateDay(event, date) {
    const { key } = event
    let next
    if (Object.hasOwn(dayOffsets, key)) next = geserTanggal(date, dayOffsets[key])
    if (key === 'Home') next = awalMinggu(date)
    if (key === 'End') next = geserTanggal(awalMinggu(date), 6)
    if (key === 'PageUp' || key === 'PageDown') next = geserBulan(date, key === 'PageUp' ? -1 : 1)
    if (!next) return

    event.preventDefault()
    if (next !== cursor) {
      focusOnRender.current = true
      setCursor(next)
    }
  }

  return (
    <div className="min-w-0">
      <Input
        as="button"
        type="button"
        ref={trigger}
        label={label}
        aria-label={`${label}, ${range}`}
        name={name}
        error={error}
        disabled={disabled}
        style={{ anchorName }}
        popoverTarget={popoverId}
        aria-haspopup="dialog"
        aria-expanded={open}
      >
        <span className="flex items-center justify-between gap-2 text-left">
          <span>{range}</span>
          <CalendarDays size={18} className="shrink-0 text-brand-600" aria-hidden="true" />
        </span>
      </Input>
      <div
        ref={popover}
        id={popoverId}
        popover="auto"
        role="dialog"
        aria-label="Kalender periode piket"
        style={{ positionAnchor: anchorName }}
        className="periode-popover glass-modal max-h-[calc(100dvh-1rem)] w-80 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-2xl border border-slate-200/80 p-3 text-slate-900"
        onToggle={toggle}
        onKeyDown={(event) => {
          if (event.key === 'Escape') {
            event.preventDefault()
            event.stopPropagation()
            close()
          }
        }}
      >
        <div className="mb-2 flex items-center justify-between gap-1 border-b border-slate-100 pb-2">
          <Button
            variant="ghost" aria-label="Bulan sebelumnya" disabled={month === tanggalMinimum}
            onClick={() => setCursor(geserBulan(cursor, -1))}
          >
            <ChevronLeft size={17} aria-hidden="true" />
          </Button>
          <p className="text-center text-sm font-semibold text-slate-900" aria-live="polite">{monthFormat.format(new Date(month))}</p>
          <Button
            variant="ghost" aria-label="Bulan berikutnya" disabled={monthKey === tanggalMaksimum.slice(0, 7)}
            onClick={() => setCursor(geserBulan(cursor, 1))}
          >
            <ChevronRight size={17} aria-hidden="true" />
          </Button>
        </div>
        <table
          role="grid" aria-label="Pilih satu tanggal untuk memilih minggunya"
          className="w-full table-fixed border-separate border-spacing-x-0 border-spacing-y-1.5 text-center text-sm"
        >
          <thead>
            <tr>
              {dayNames.map((day) => (
                <th key={day} scope="col" aria-label={day} className="pb-2 text-xs font-semibold text-slate-500">{day.slice(0, 3)}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {mingguDalamBulan(month).map((week) => (
              <tr key={week} aria-selected={week === value}>
                {dayNames.map((day, index) => {
                  const date = geserTanggal(week, index)
                  if (index > 0 && date === geserTanggal(week, index - 1)) return <td key={day} />

                  const selected = week === value
                  const color = selected ? 'bg-brand-600 text-white' : ''
                  const edge = index === 0 ? 'rounded-l-lg' : index === 6 || date === tanggalMaksimum ? 'rounded-r-lg' : ''
                  return (
                    <td key={day} className={`${color} ${edge}`}>
                      <button
                        type="button"
                        ref={date === cursor ? focusedDay : null}
                        tabIndex={date === cursor ? 0 : -1}
                        aria-label={dayFormat.format(new Date(date))}
                        aria-current={date === today ? 'date' : undefined}
                        className={`relative h-10 w-full rounded-lg text-sm focus-visible:z-10 focus-visible:outline-2 focus-visible:-outline-offset-2 ${selected ? 'hover:bg-brand-700 focus-visible:outline-white' : 'hover:bg-brand-50 focus-visible:outline-brand-600'} ${!selected && !date.startsWith(monthKey) ? 'text-slate-400' : ''} ${date === today && !selected ? 'font-bold text-brand-600' : ''}`}
                        onKeyDown={(event) => navigateDay(event, date)}
                        onClick={() => select(date)}
                      >
                        {Number(date.slice(-2))}
                      </button>
                    </td>
                  )
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}
