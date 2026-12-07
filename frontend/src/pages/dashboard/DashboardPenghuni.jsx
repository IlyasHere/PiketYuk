import { CalendarDays, ClipboardList, History } from 'lucide-react'
import { Link } from 'react-router'
import { statusLabels } from '../../components/common/jadwalColumns.jsx'
import Card from '../../components/ui/Card.jsx'
import { formatPeriode } from '../../utils/formatTanggal.js'
import JadwalPribadiList from '../jadwal/JadwalPribadiList.jsx'

const links = [
  { to: '/tugas', label: 'Daftar tugas', icon: ClipboardList },
  { to: '/jadwal', label: 'Jadwal pribadi', icon: CalendarDays },
  { to: '/penghuni/riwayat', label: 'Riwayat piket', icon: History },
]

export default function DashboardPenghuni({ data }) {
  const statistics = [
    ['Total jadwal', data.total_jadwal],
    ...Object.entries(statusLabels).map(([status, label]) => [label, data[`total_${status}`]]),
  ]

  return (
    <div className="space-y-8 sm:space-y-10">
      <p className="w-fit rounded-lg bg-brand-50 px-3 py-2 text-sm font-medium text-brand-700">{formatPeriode(data.periode.mulai)} WIB</p>
      <dl className="dashboard-metrics grid grid-cols-1 gap-5 min-[480px]:grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 xl:gap-6">
        {statistics.map(([label, value]) => (
          <Card key={label} className="border-t-4 border-t-brand-600">
            <dt className="text-sm font-medium text-slate-600">{label}</dt>
            <dd className="mt-2 text-3xl font-semibold tracking-tight tabular-nums text-slate-900">{value}</dd>
          </Card>
        ))}
      </dl>
      <nav aria-label="Akses cepat penghuni" className="flex flex-wrap gap-4">
        {links.map(({ to, label, icon: Icon }) => (
          <Link
            key={to}
            to={to}
            className="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-brand-700 shadow-sm hover:border-brand-100 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          >
            <Icon size={17} aria-hidden="true" /> {label}
          </Link>
        ))}
      </nav>
      <section className="space-y-3" aria-labelledby="jadwal-minggu-ini">
        <h3 id="jadwal-minggu-ini" className="text-lg font-semibold tracking-tight">Jadwal minggu ini</h3>
        <JadwalPribadiList schedules={data.jadwal_pribadi_minggu_ini} emptyMessage="Anda belum memiliki jadwal piket minggu ini." />
      </section>
    </div>
  )
}
