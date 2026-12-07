export default function Table({ columns, rows, rowKey, label }) {
  return (
    <div
      role="region"
      aria-label={label}
      tabIndex={0}
      className="max-w-full overflow-x-auto rounded-xl border border-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
    >
      <table className="w-full min-w-max text-left text-sm">
        <thead className="bg-slate-50 text-slate-600">
          <tr>
            {columns.map(({ key, label: heading }) => (
              <th key={key} scope="col" className="px-4 py-3 text-xs font-semibold tracking-wide uppercase sm:px-5">{heading}</th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-200 border-t border-slate-200 bg-white">
          {rows.map((row) => (
            <tr key={row[rowKey]} className="hover:bg-slate-50/70">
              {columns.map(({ key, render }) => (
                <td key={key} className="px-4 py-3.5 text-slate-700 sm:px-5">{render ? render(row) : row[key]}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
