import { useEffect, useRef, useState } from 'react'

export default function Table({ columns, rows, rowKey, label }) {
  const regionRef = useRef(null)
  const tableRef = useRef(null)
  const [canScroll, setCanScroll] = useState(false)
  const [scrollPosition, setScrollPosition] = useState(0)

  useEffect(() => {
    const region = regionRef.current
    const table = tableRef.current
    if (!region || !table) return undefined

    const updateScroll = () => {
      const distance = region.scrollWidth - region.clientWidth
      setCanScroll(distance > 1)
      setScrollPosition(distance > 0 ? Math.round((region.scrollLeft / distance) * 100) : 0)
    }
    const observer = new globalThis.ResizeObserver(updateScroll)
    observer.observe(region)
    observer.observe(table)
    region.addEventListener('scroll', updateScroll, { passive: true })
    updateScroll()

    return () => {
      observer.disconnect()
      region.removeEventListener('scroll', updateScroll)
    }
  }, [columns.length, rows.length])

  function moveTable(event) {
    const region = regionRef.current
    if (!region) return
    region.scrollLeft = (region.scrollWidth - region.clientWidth) * Number(event.target.value) / 100
    setScrollPosition(Number(event.target.value))
  }

  return (
    <div className="min-w-0">
      <div
        ref={regionRef}
        role="region"
        aria-label={label}
        tabIndex={0}
        className="ui-table-region max-w-full overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
      >
        <table ref={tableRef} className="ui-table w-full min-w-max text-left text-sm">
          <thead className="text-slate-600">
            <tr>
              {columns.map(({ key, label: heading }) => (
                <th key={key} scope="col" className="px-5 py-3 text-xs font-medium tracking-wide uppercase">{heading}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row[rowKey]}>
                {columns.map(({ key, label: heading, render }) => (
                  <td key={key} data-label={heading} className="px-5 py-4 text-slate-700">{render ? render(row) : row[key]}</td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {canScroll && (
        <div className="ui-table-scroll-hint mt-3">
          <input
            type="range"
            min="0"
            max="100"
            value={scrollPosition}
            onChange={moveTable}
            aria-label={`Geser tabel ${label} ke samping`}
            className="ui-table-slider w-full"
          />
          <p className="text-right text-xs text-slate-500">Geser untuk melihat kolom lain</p>
        </div>
      )}
    </div>
  )
}
