export default function Table({ columns, rows, rowKey, label }) {
  return (
    <div
      role="region"
      aria-label={label}
      tabIndex={0}
      className="max-w-full overflow-x-auto rounded-lg border border-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-700"
    >
      <table className="w-full min-w-max text-left text-sm">
        <thead className="bg-zinc-50 text-zinc-700">
          <tr>
            {columns.map(({ key, label: heading }) => (
              <th key={key} scope="col" className="px-3 py-2.5 font-semibold sm:px-4">{heading}</th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-zinc-200 border-t border-zinc-200 bg-white">
          {rows.map((row) => (
            <tr key={row[rowKey]}>
              {columns.map(({ key, render }) => (
                <td key={key} className="px-3 py-3 text-zinc-800 sm:px-4">{render ? render(row) : row[key]}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
