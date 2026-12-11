import { ClipboardCheck } from 'lucide-react'

export default function Brand() {
  return (
    <div className="flex items-center gap-3">
      <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm">
        <ClipboardCheck size={19} aria-hidden="true" />
      </span>
      <span className="text-base font-bold tracking-tight text-slate-900">PiketYuk</span>
    </div>
  )
}
