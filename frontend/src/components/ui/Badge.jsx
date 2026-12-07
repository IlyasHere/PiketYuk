const toneByLabel = {
  'Belum dikerjakan': 'bg-slate-100 text-slate-600',
  'Menunggu verifikasi': 'bg-amber-100 text-amber-800',
  Ditolak: 'bg-red-100 text-red-700',
  Selesai: 'bg-emerald-100 text-emerald-700',
}

export default function Badge({ children }) {
  const tone = toneByLabel[children] ?? 'bg-brand-50 text-brand-700'
  return (
    <span className={`inline-flex w-fit items-center rounded-full px-2.5 py-1 text-xs leading-5 font-semibold ${tone}`}>
      {children}
    </span>
  )
}
