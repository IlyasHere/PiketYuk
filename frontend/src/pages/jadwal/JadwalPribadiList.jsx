import { statusLabels } from '../../components/common/jadwalColumns.jsx'
import Badge from '../../components/ui/Badge.jsx'
import Card from '../../components/ui/Card.jsx'
import { formatTanggal } from '../../utils/formatTanggal.js'

export default function JadwalPribadiList({ schedules, emptyMessage, renderActions }) {
  if (schedules.length === 0) {
    return <Card><p className="text-sm text-zinc-600">{emptyMessage}</p></Card>
  }

  return (
    <ul className="grid gap-3 md:grid-cols-2">
      {schedules.map((schedule) => (
        <li key={schedule.id_jadwal} className="min-w-0">
          <Card className="space-y-3">
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="wrap-anywhere font-semibold">{schedule.tugas.nama_tugas}</p>
                <p className="wrap-anywhere text-sm text-zinc-600">{schedule.tugas.lokasi_tugas}</p>
              </div>
              <Badge>{statusLabels[schedule.status_pengerjaan]}</Badge>
            </div>
            <time className="block text-sm text-zinc-600" dateTime={schedule.tanggal_piket}>
              {formatTanggal(schedule.tanggal_piket)}
            </time>
            {schedule.status_pengerjaan === 'ditolak' && schedule.catatan_verifikasi && (
              <div className="space-y-1 rounded-md bg-zinc-100 px-3 py-2 text-sm">
                <p className="font-medium">Alasan penolakan</p>
                <p className="wrap-anywhere whitespace-pre-wrap text-zinc-700">{schedule.catatan_verifikasi}</p>
              </div>
            )}
            {renderActions?.(schedule)}
          </Card>
        </li>
      ))}
    </ul>
  )
}
