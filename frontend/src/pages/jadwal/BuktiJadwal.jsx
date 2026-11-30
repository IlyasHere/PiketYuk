import { useCallback, useEffect, useRef, useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import { statusLabels } from '../../components/common/jadwalColumns.jsx'
import Badge from '../../components/ui/Badge.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import { jadwalService } from '../../services/jadwalService.js'
import { formatTanggal } from '../../utils/formatTanggal.js'

function FotoBukti({ blob, onReady }) {
  const imageRef = useRef(null)
  const [invalid, setInvalid] = useState(false)

  useEffect(() => {
    const image = imageRef.current
    const url = globalThis.URL.createObjectURL(blob)
    image.src = url
    return () => {
      image.removeAttribute('src')
      globalThis.URL.revokeObjectURL(url)
    }
  }, [blob])

  return (
    <>
      <img
        ref={imageRef}
        alt="Foto bukti piket"
        hidden={invalid}
        className="max-h-[45dvh] w-full rounded-lg border border-zinc-200 bg-zinc-50 object-contain"
        onLoad={() => onReady(true)}
        onError={() => {
          setInvalid(true)
          onReady(false)
        }}
      />
      {invalid && <p role="alert" className="text-sm text-zinc-700">Foto bukti tidak dapat ditampilkan.</p>}
    </>
  )
}

export default function BuktiJadwal({ schedule, pending, error, clearError, onDecide, onReload }) {
  const id = schedule.id_jadwal
  const loadPhoto = useCallback((signal) => jadwalService.getEvidence(id, signal), [id])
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
      <div className="space-y-1 text-sm">
        <p className="wrap-anywhere font-medium">{schedule.tugas.nama_tugas} · {schedule.tugas.lokasi_tugas}</p>
        <p className="wrap-anywhere text-zinc-600">{schedule.penghuni.nama_penghuni} · {formatTanggal(schedule.tanggal_piket)}</p>
        <Badge>{statusLabels[schedule.status_pengerjaan]}</Badge>
      </div>
      <ApiPreview load={loadPhoto}>
        {(blob) => <FotoBukti blob={blob} onReady={setPhotoReady} />}
      </ApiPreview>
      {schedule.catatan_verifikasi && (
        <div className="space-y-1 text-sm">
          <p className="font-medium">Catatan verifikasi</p>
          <p className="wrap-anywhere whitespace-pre-wrap text-zinc-700">{schedule.catatan_verifikasi}</p>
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
