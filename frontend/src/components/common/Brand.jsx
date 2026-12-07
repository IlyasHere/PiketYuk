import { ClipboardCheck } from 'lucide-react'

export default function Brand({ inverse = false }) {
  return (
    <div className="flex items-center gap-3">
      <span className={`inline-flex size-11 shrink-0 items-center justify-center rounded-2xl shadow-sm ${inverse ? 'bg-white text-brand-600' : 'bg-brand-600 text-white'}`}>
        <ClipboardCheck size={22} aria-hidden="true" />
      </span>
      <span className={`text-lg font-semibold tracking-tight ${inverse ? 'text-white' : 'text-slate-900'}`}>PiketYuk<span className={inverse ? 'text-brand-100' : 'text-brand-600'}>.</span></span>
    </div>
  )
}
