import { CalendarDays, CircleCheck, ClipboardList, Image, Users } from 'lucide-react'
import { jadwalColumns } from '../../components/common/jadwalColumns.jsx'
import Card from '../../components/ui/Card.jsx'
import Table from '../../components/ui/Table.jsx'
import { formatPeriode } from '../../utils/formatTanggal.js'

const percentFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 })

function DashboardTable({ title, rows, rowKey, columns, emptyMessage }) {
  return (
    <Card className="space-y-4">
      <h3 className="text-lg font-medium tracking-tight">{title}</h3>
      {rows.length > 0
        ? <Table label={title} rows={rows} rowKey={rowKey} columns={columns} />
        : <p className="rounded-lg border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-600">{emptyMessage}</p>}
    </Card>
  )
}

function UnscheduledResidents({ residents, emptyMessage }) {
  return (
    <Card className="space-y-4">
      <h3 className="text-lg font-medium tracking-tight">Penghuni belum terjadwal</h3>
      {residents.length > 0 ? (
        <ul className="space-y-3" aria-label="Penghuni belum terjadwal">
          {residents.map((resident) => (
            <li key={resident.id_penghuni} className="flex min-w-0 items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3.5">
              <span className="min-w-0 wrap-anywhere text-sm font-medium text-slate-900">{resident.nama_penghuni}</span>
              <span className="shrink-0 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700" aria-label={`Kamar ${resident.nomor_kamar}`}>
                Kamar {resident.nomor_kamar}
              </span>
            </li>
          ))}
        </ul>
      ) : (
        <p className="rounded-lg border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-600">{emptyMessage}</p>
      )}
    </Card>
  )
}

export default function DashboardPengelola({ data }) {
  const metrics = [
    { label: 'Total penghuni', value: data.total_penghuni, icon: Users },
    { label: 'Jenis tugas', value: data.total_tugas, icon: ClipboardList },
    { label: 'Jadwal minggu ini', value: data.total_jadwal, icon: CalendarDays },
    { label: 'Piket selesai', value: data.total_selesai, icon: CircleCheck },
  ]

  return (
    <div className="space-y-8 sm:space-y-10">
      <p className="w-fit rounded-lg bg-brand-50 px-3 py-2 text-sm font-medium text-brand-700">{formatPeriode(data.periode.mulai)} WIB</p>

      <dl className="dashboard-metrics grid grid-cols-1 gap-5 min-[480px]:grid-cols-2 xl:grid-cols-4 xl:gap-6">
        {metrics.map(({ label, value, icon: Icon }) => (
          <Card key={label} className="flex flex-col justify-between gap-5">
            <dt className="flex items-center gap-3 text-sm font-medium text-slate-600">
              <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><Icon size={18} aria-hidden="true" /></span>
              <span>{label}</span>
            </dt>
            <dd className="text-3xl font-semibold tracking-tight tabular-nums text-slate-900">{value}</dd>
          </Card>
        ))}
      </dl>

      <div className="grid gap-5 md:grid-cols-2 xl:gap-6">
        <Card className="flex flex-col justify-between gap-3">
          <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <h3 className="text-sm font-semibold">Penyelesaian minggu ini</h3>
            <p className="text-2xl font-semibold tabular-nums text-brand-600">{percentFormat.format(data.persentase_penyelesaian)}%</p>
          </div>
          <progress
            aria-label="Persentase penyelesaian piket minggu ini"
            value={data.persentase_penyelesaian}
            max={100}
            className="h-2 w-full appearance-none overflow-hidden rounded-full bg-slate-200 [&::-moz-progress-bar]:bg-brand-600 [&::-webkit-progress-bar]:bg-slate-200 [&::-webkit-progress-value]:bg-brand-600"
          />
        </Card>
        <Card className="space-y-2">
          <h3 className="flex items-center gap-2 text-sm font-semibold">
            <Image size={17} className="shrink-0 text-slate-700" aria-hidden="true" />
            Bukti menunggu verifikasi
          </h3>
          <p className="text-2xl font-semibold tabular-nums">{data.total_menunggu_verifikasi}</p>
        </Card>
      </div>

      <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1.45fr)_minmax(18rem,0.85fr)] xl:gap-6">
        <DashboardTable
          title="Piket yang bisa dikerjakan"
          rows={data.jadwal_hari_ini}
          columns={jadwalColumns}
          rowKey="id_jadwal"
          emptyMessage="Tidak ada piket yang bisa dikerjakan minggu ini."
        />
        <UnscheduledResidents
          residents={data.penghuni_belum_terjadwal}
          emptyMessage={data.total_penghuni === 0 ? 'Belum ada penghuni.' : 'Semua penghuni sudah mendapat jadwal minggu ini.'}
        />
      </div>

      <DashboardTable
        title="Jadwal minggu ini"
        rows={data.jadwal_minggu_ini}
        columns={jadwalColumns}
        rowKey="id_jadwal"
        emptyMessage="Belum ada jadwal piket minggu ini."
      />
    </div>
  )
}
