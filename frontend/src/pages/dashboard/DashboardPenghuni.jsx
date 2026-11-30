import { CalendarDays, ClipboardList, History } from 'lucide-react'
import { Link } from 'react-router'
import { statusLabels } from '../../components/common/jadwalColumns.jsx'
import Card from '../../components/ui/Card.jsx'
import { formatTanggal } from '../../utils/formatTanggal.js'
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
    <>
      <p className="text-sm text-zinc-600">{formatTanggal(data.periode.mulai)} – {formatTanggal(data.periode.akhir)} WIB</p>
      <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        {statistics.map(([label, value]) => (
          <Card key={label}>
            <dt className="text-sm font-medium text-zinc-600">{label}</dt>
            <dd className="mt-2 text-3xl font-semibold tracking-tight tabular-nums">{value}</dd>
          </Card>
        ))}
      </dl>
      <nav aria-label="Akses cepat penghuni" className="flex flex-wrap gap-2">
        {links.map(({ to, label, icon: Icon }) => (
          <Link
            key={to}
            to={to}
            className="inline-flex min-h-11 items-center gap-2 rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-700"
          >
            <Icon size={17} aria-hidden="true" /> {label}
          </Link>
        ))}
      </nav>
      <section className="space-y-3" aria-labelledby="jadwal-minggu-ini">
        <h3 id="jadwal-minggu-ini" className="text-lg font-semibold tracking-tight">Jadwal minggu ini</h3>
        <JadwalPribadiList schedules={data.jadwal_pribadi_minggu_ini} emptyMessage="Anda belum memiliki jadwal piket minggu ini." />
      </section>
    </>
  )
}
