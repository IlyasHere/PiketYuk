export default function ApiFeedback({ pending, error, loadingText = 'Memuat data…' }) {
  if (pending) {
    return <p className="rounded-lg border border-brand-100 bg-brand-50 px-3 py-2 text-sm text-brand-700" role="status">{loadingText}</p>
  }

  if (error) {
    const errors = Object.entries(error.fields ?? {})
    return (
      <div className="rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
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
