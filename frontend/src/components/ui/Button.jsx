const variants = {
  primary: 'border-zinc-900 bg-zinc-900 text-white hover:bg-zinc-800',
  secondary: 'border-zinc-300 bg-white text-zinc-900 hover:bg-zinc-100',
  ghost: 'border-transparent text-zinc-700 hover:bg-zinc-100',
}

export default function Button({ variant = 'primary', type = 'button', className = '', children, ...props }) {
  return (
    <button
      {...props}
      type={type}
      className={`inline-flex min-h-11 items-center justify-center gap-2 rounded-md border px-3 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-700 disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]} ${className}`}
    >
      {children}
    </button>
  )
}
