import { ClipboardCheck } from 'lucide-react'

export default function Brand() {
  return (
    <div className="flex items-center gap-3">
      <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-white">
        <ClipboardCheck size={19} aria-hidden="true" />
      </span>
      <span className="text-base font-bold tracking-tight text-zinc-900">PiketYuk</span>
    </div>
  )
}
