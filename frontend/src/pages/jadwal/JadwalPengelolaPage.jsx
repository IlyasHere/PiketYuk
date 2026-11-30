import { ChevronLeft, ChevronRight, Image, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import { jadwalColumns, statusLabels } from '../../components/common/jadwalColumns.jsx'
import Button from '../../components/ui/Button.jsx'
import Card from '../../components/ui/Card.jsx'
import Input from '../../components/ui/Input.jsx'
import Table from '../../components/ui/Table.jsx'
import { jadwalService } from '../../services/jadwalService.js'
import { formatTanggal } from '../../utils/formatTanggal.js'
import { awalMinggu, geserTanggal, tanggalJakarta, tanggalMaksimum, tanggalMinimum } from '../../utils/mingguPiket.js'
import JadwalDialog from './JadwalDialog.jsx'

const columns = [
  ...jadwalColumns,
  { key: 'lokasi', label: 'Lokasi', render: ({ tugas }) => tugas.lokasi_tugas },
]

function JadwalActions({ schedule, openDialog }) {
  const name = schedule.penghuni.nama_penghuni
  const proofLabel = schedule.status_pengerjaan === 'menunggu_verifikasi' ? 'Verifikasi bukti' : 'Lihat bukti'

  return (
    <div className="flex gap-1">
      {schedule.bukti_foto ? (
        <Button
          variant="ghost"
          title={proofLabel}
          aria-label={`${proofLabel} ${name}`}
          onClick={() => openDialog({ type: 'proof', schedule })}
        >
          <Image size={16} aria-hidden="true" />
        </Button>
      ) : (
        <Button
          variant="ghost"
          title="Edit jadwal"
          aria-label={`Edit jadwal ${name}`}
          onClick={() => openDialog({ type: 'edit', schedule })}
        >
          <Pencil size={16} aria-hidden="true" />
        </Button>
      )}
      <Button
        variant="ghost"
        title="Hapus jadwal"
        aria-label={`Hapus jadwal ${name}`}
        onClick={() => openDialog({ type: 'remove', schedule })}
      >
        <Trash2 size={16} aria-hidden="true" />
      </Button>
    </div>
  )
}

export default function JadwalPengelolaPage() {
  const [weekStart, setWeekStart] = useState(() => awalMinggu(tanggalJakarta()))
  const [dateFilter, setDateFilter] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [dialog, setDialog] = useState(null)
  const [version, setVersion] = useState(0)
  const [notice, setNotice] = useState('')
  const weekEnd = geserTanggal(weekStart, 6)
  const tableColumns = [
    ...columns,
    { key: 'aksi', label: 'Aksi', render: (schedule) => <JadwalActions schedule={schedule} openDialog={setDialog} /> },
  ]

  function shiftWeek(days) {
    setWeekStart(geserTanggal(weekStart, days))
    setDateFilter('')
  }

  function filterDate(event) {
    const date = event.target.value
    if (!event.target.validity.valid) return
    setDateFilter(date)
    if (date) setWeekStart(awalMinggu(date))
  }

  function refresh(message = '', savedDate) {
    setDialog(null)
    setNotice(message)
    setVersion((current) => current + 1)
    if (savedDate) {
      setWeekStart(awalMinggu(savedDate))
      setDateFilter('')
      setStatusFilter('')
    }
  }

  return (
    <Card className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap items-center gap-2">
          <Button variant="secondary" aria-label="Minggu sebelumnya" disabled={weekStart === tanggalMinimum} onClick={() => shiftWeek(-7)}>
            <ChevronLeft size={17} aria-hidden="true" />
          </Button>
          <Button variant="secondary" aria-label="Minggu berikutnya" disabled={weekEnd === tanggalMaksimum} onClick={() => shiftWeek(7)}>
            <ChevronRight size={17} aria-hidden="true" />
          </Button>
          <h2 className="text-sm font-semibold sm:text-base">
            {formatTanggal(weekStart)} – {formatTanggal(weekEnd)} WIB
          </h2>
        </div>
        <Button onClick={() => setDialog({ type: 'create' })}>
          <Plus size={17} aria-hidden="true" /> Tambah jadwal
        </Button>
      </div>
      <div className="grid gap-3 sm:max-w-lg sm:grid-cols-2">
        <Input
          type="date" label="Filter tanggal" value={dateFilter} onChange={filterDate}
          min={tanggalMinimum} max={tanggalMaksimum}
        />
        <Input as="select" label="Filter status" value={statusFilter} onChange={(event) => setStatusFilter(event.target.value)}>
          <option value="">Semua status</option>
          {Object.entries(statusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
        </Input>
      </div>
      {notice && <p className="rounded-md bg-zinc-100 px-3 py-2 text-sm text-zinc-800" role="status">{notice}</p>}
      <ApiPreview key={version} load={jadwalService.list}>
        {(schedules) => {
          const rows = schedules.filter(({ tanggal_piket, status_pengerjaan }) =>
            tanggal_piket >= weekStart && tanggal_piket <= weekEnd &&
            (!dateFilter || tanggal_piket === dateFilter) &&
            (!statusFilter || status_pengerjaan === statusFilter))
            .sort((first, second) => first.tanggal_piket.localeCompare(second.tanggal_piket))

          if (rows.length === 0) {
            return (
              <p className="py-4 text-sm text-zinc-600">
                {dateFilter || statusFilter ? 'Tidak ada jadwal yang cocok dengan filter.' : 'Belum ada jadwal piket pada minggu ini.'}
              </p>
            )
          }

          return <Table label="Jadwal piket mingguan" columns={tableColumns} rows={rows} rowKey="id_jadwal" />
        }}
      </ApiPreview>
      <JadwalDialog
        dialog={dialog}
        defaultDate={dateFilter || weekStart}
        onClose={() => setDialog(null)}
        onChanged={refresh}
      />
    </Card>
  )
}
