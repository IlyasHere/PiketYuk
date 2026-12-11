import { useRef, useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import BuktiPrivat from '../../components/common/BuktiPrivat.jsx'
import { statusLabels } from '../../components/common/jadwalColumns.jsx'
import Badge from '../../components/ui/Badge.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import { formatPeriode } from '../../utils/formatTanggal.js'

export default function BuktiJadwal({ schedule, pending, error, clearError, onDecide, onReload }) {
  const [photoReady, setPhotoReady] = useState(false)
  const [note, setNote] = useState('')
  const [validation, setValidation] = useState('')
  const noteInput = useRef(null)
  const needsReview = schedule.status_pengerjaan === 'menunggu_verifikasi'
  const noteError = error?.fields?.catatan_verifikasi?.join(' ')
  const conflict = error?.status === 409
  const cannotDecide = pending || !photoReady || conflict

  function decide(decision) {
    if (cannotDecide) return

    const trimmed = note.trim()
    let warning = ''
    if (decision === 'tolak' && !trimmed) warning = 'Isi alasan penolakan.'
    if (Array.from(trimmed).length > 500) warning = 'Catatan maksimal 500 karakter.'

    setValidation(warning)
    clearError()
    if (warning) {
      noteInput.current.focus()
      return
    }
    onDecide(decision, trimmed || null)
  }

  return (
    <div className="space-y-4" aria-busy={pending}>
      <div className="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
        <p className="wrap-anywhere font-medium">{schedule.tugas.nama_tugas} · {schedule.tugas.lokasi_tugas}</p>
        <p className="wrap-anywhere text-slate-600">{schedule.penghuni.nama_penghuni} · {formatPeriode(schedule.tanggal_piket)}</p>
        <Badge>{statusLabels[schedule.status_pengerjaan]}</Badge>
      </div>
      <BuktiPrivat scheduleId={schedule.id_jadwal} onReady={setPhotoReady} />
      {schedule.catatan_verifikasi && (
        <div className="space-y-1 rounded-lg border border-red-100 bg-red-50 p-3 text-sm">
          <p className="font-medium">Catatan verifikasi</p>
          <p className="wrap-anywhere whitespace-pre-wrap text-slate-700">{schedule.catatan_verifikasi}</p>
        </div>
      )}
      {needsReview && (
        <>
          <Input
            as="textarea"
            ref={noteInput}
            label="Catatan verifikasi"
            placeholder="Wajib diisi saat menolak"
            rows={3}
            value={note}
            error={validation || noteError}
            disabled={pending}
            onChange={(event) => {
              setNote(event.target.value)
              setValidation('')
              if (noteError) clearError()
            }}
          />
          <ApiFeedback pending={pending} error={noteError ? null : error} loadingText="Menyimpan keputusan…" />
          <div className="flex flex-wrap justify-end gap-2">
            {conflict && <Button variant="secondary" onClick={onReload}>Muat ulang jadwal</Button>}
            <Button variant="secondary" disabled={cannotDecide} onClick={() => decide('tolak')}>Tolak bukti</Button>
            <Button disabled={cannotDecide} onClick={() => decide('setujui')}>Setujui bukti</Button>
          </div>
        </>
      )}
    </div>
  )
}
