import { useId } from 'react'

export default function Input({ as: Field = 'input', label, error, id, endAdornment, ...props }) {
  const generatedId = useId()
  const inputId = id ?? generatedId

  return (
    <div className="space-y-1.5">
      <label className="block text-sm font-semibold text-slate-700" htmlFor={inputId}>{label}</label>
      <div className="relative">
        <Field
          {...props}
          id={inputId}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${inputId}-error` : undefined}
          className={`ui-input block min-h-11 w-full rounded-xl border bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 disabled:bg-slate-100 ${error ? 'border-red-500' : 'border-slate-200 hover:border-slate-300'} ${endAdornment ? 'pr-12' : ''}`}
        />
        {endAdornment}
      </div>
      {error && <p id={`${inputId}-error`} role="alert" className="text-sm text-red-700">{error}</p>}
    </div>
  )
}
