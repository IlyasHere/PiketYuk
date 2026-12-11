import { statusLabels } from '../../components/common/jadwalColumns.jsx'
import Badge from '../../components/ui/Badge.jsx'
import Card from '../../components/ui/Card.jsx'
import { formatPeriode } from '../../utils/formatTanggal.js'

export default function JadwalPribadiList({ schedules, emptyMessage, renderActions }) {
  if (schedules.length === 0) {
    return <Card><p className="text-sm text-slate-600">{emptyMessage}</p></Card>
  }

  return (
    <ul className="grid gap-4 lg:grid-cols-2">
      {schedules.map((schedule) => (
        <li key={schedule.id_jadwal} className="min-w-0">
          <Card className="flex h-full flex-col gap-4 border-l-4 border-l-brand-600">
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="wrap-anywhere text-base font-semibold text-slate-900">{schedule.tugas.nama_tugas}</p>
                <p className="mt-1 wrap-anywhere text-sm text-slate-500">{schedule.tugas.lokasi_tugas}</p>
              </div>
              <Badge>{statusLabels[schedule.status_pengerjaan]}</Badge>
            </div>
            <p className="w-fit rounded-lg bg-slate-50 px-3 py-2 text-sm font-medium text-slate-600">{formatPeriode(schedule.tanggal_piket)} WIB</p>
            {schedule.status_pengerjaan === 'ditolak' && schedule.catatan_verifikasi && (
              <div className="space-y-1 rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm">
                <p className="font-medium">Alasan penolakan</p>
                <p className="wrap-anywhere whitespace-pre-wrap text-red-800">{schedule.catatan_verifikasi}</p>
              </div>
            )}
            <div className="mt-auto">{renderActions?.(schedule)}</div>
          </Card>
        </li>
      ))}
    </ul>
  )
}
