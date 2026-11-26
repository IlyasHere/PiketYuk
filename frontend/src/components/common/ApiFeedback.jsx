export default function ApiFeedback({ pending, error, loadingText = 'Memuat data…' }) {
  if (pending) {
    return <p className="text-sm text-zinc-600" role="status">{loadingText}</p>
  }

  if (error) {
    const errors = Object.entries(error.fields ?? {})
    return (
      <div className="rounded-md border border-zinc-300 bg-zinc-100 px-3 py-2 text-sm text-zinc-800" role="alert">
        {errors.length > 0 ? (
          <ul>
            {errors.map(([field, messages]) => (
              <li key={field}>{messages.join(' ')}</li>
            ))}
          </ul>
        ) : <p>{error.message}</p>}
      </div>
    )
  }

  return null
}
