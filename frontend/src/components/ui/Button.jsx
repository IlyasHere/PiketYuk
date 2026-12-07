const variants = {
  primary: 'solid-primary border-brand-600 text-white hover:border-brand-700',
  secondary: 'glass-control border-slate-200 text-slate-700 hover:border-brand-200 hover:text-brand-700',
  ghost: 'border-transparent text-slate-600 hover:bg-brand-50 hover:text-brand-700',
}

export default function Button({ variant = 'primary', type = 'button', className = '', children, ...props }) {
  return (
    <button
      {...props}
      type={type}
      className={`ui-button inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]} ${className}`}
    >
      {children}
    </button>
  )
}
