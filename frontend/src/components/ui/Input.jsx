import { useId } from 'react'

export default function Input({ as: Field = 'input', label, error, id, endAdornment, ...props }) {
  const generatedId = useId()
  const inputId = id ?? generatedId

  return (
    <div className="space-y-1.5">
      <label className="block text-sm font-medium text-zinc-900" htmlFor={inputId}>{label}</label>
      <div className="relative">
        <Field
          {...props}
          id={inputId}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${inputId}-error` : undefined}
          className={`block min-h-11 w-full rounded-md border border-zinc-300 bg-white px-3 py-2.5 text-base text-zinc-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-zinc-700 disabled:bg-zinc-100 ${endAdornment ? 'pr-12' : ''}`}
        />
        {endAdornment}
      </div>
      {error && <p id={`${inputId}-error`} role="alert" className="text-sm text-zinc-700">{error}</p>}
    </div>
  )
}
