import { Camera, Image, Play, RefreshCw, X } from 'lucide-react'
import { useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import BuktiPrivat from '../../components/common/BuktiPrivat.jsx'
import Button from '../../components/ui/Button.jsx'
import Modal from '../../components/ui/Modal.jsx'
import { getDashboard } from '../../services/dashboardService.js'
import { jadwalService } from '../../services/jadwalService.js'
import { useApiAction } from '../../utils/useApiAction.js'
import JadwalPribadiList from './JadwalPribadiList.jsx'
import KirimBuktiForm from './KirimBuktiForm.jsx'

const uploadStatuses = ['belum_dikerjakan', 'sedang_dikerjakan', 'ditolak']

async function loadSchedules(signal) {
  const schedules = await jadwalService.list(signal)
  return schedules.sort((first, second) => second.tanggal_piket.localeCompare(first.tanggal_piket) || second.id_jadwal - first.id_jadwal)
}

async function loadHistory(signal) {
  const data = await getDashboard(signal)
  return data.riwayat_piket
}

function JadwalActions({ schedule, pending, onStart, onOpen }) {
  const status = schedule.status_pengerjaan

  return (
    <div className="flex flex-wrap gap-2">
      {status === 'belum_dikerjakan' && (
        <Button variant="secondary" disabled={pending} onClick={() => onStart(schedule.id_jadwal)}>
          <Play size={16} aria-hidden="true" /> Mulai piket
        </Button>
      )}
      {uploadStatuses.includes(status) && (
        <Button disabled={pending} onClick={() => onOpen({ type: 'upload', schedule })}>
          <Camera size={16} aria-hidden="true" /> {status === 'ditolak' ? 'Kirim ulang bukti' : 'Kirim bukti'}
        </Button>
      )}
      {schedule.bukti_foto && (
        <Button variant="secondary" disabled={pending} onClick={() => onOpen({ type: 'proof', schedule })}>
          <Image size={16} aria-hidden="true" /> Lihat bukti
        </Button>
      )}
    </div>
  )
}

export default function JadwalPenghuniPage({ history = false }) {
  const [dialog, setDialog] = useState(null)
  const [version, setVersion] = useState(0)
  const [notice, setNotice] = useState('')
  const { pending, error, run, clearError } = useApiAction()
  const isProof = dialog?.type === 'proof'

  function refresh(message = '') {
    clearError()
    setDialog(null)
    setNotice(message)
    setVersion((current) => current + 1)
  }

  function open(nextDialog) {
    clearError()
    setDialog(nextDialog)
  }

  function close() {
    if (!pending) open(null)
  }

  function start(id) {
    if (pending) return
    setNotice('')
    run(async () => {
      await jadwalService.updateStatus(id, 'sedang_dikerjakan')
      refresh('Piket dimulai.')
    })
  }

  function upload(photo) {
    if (pending) return
    setNotice('')
    return run(async () => {
      await jadwalService.uploadEvidence(dialog.schedule.id_jadwal, photo)
      refresh('Foto bukti berhasil dikirim. Menunggu verifikasi pengelola.')
    })
  }

  return (
    <section className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-xl font-semibold tracking-tight">{history ? 'Jadwal sebelumnya' : 'Jadwal pribadi'}</h2>
        <Button variant="secondary" disabled={pending} onClick={() => refresh()}>
          <RefreshCw size={16} aria-hidden="true" /> Muat ulang
        </Button>
      </div>
      {notice && <p role="status" className="rounded-md bg-zinc-100 px-3 py-2 text-sm text-zinc-800">{notice}</p>}
      {!dialog && <ApiFeedback pending={pending} error={error} loadingText="Memulai piket…" />}
      <ApiPreview key={version} load={history ? loadHistory : loadSchedules}>
        {(schedules) => (
          <JadwalPribadiList
            schedules={schedules}
            emptyMessage={history ? 'Anda belum memiliki riwayat piket.' : 'Anda belum memiliki jadwal piket.'}
            renderActions={(schedule) => <JadwalActions schedule={schedule} pending={pending} onStart={start} onOpen={open} />}
          />
        )}
      </ApiPreview>
      <Modal
        id="dialog-bukti-penghuni"
        open={dialog !== null}
        onClose={close}
        labelledBy="judul-dialog-bukti-penghuni"
        className="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl"
      >
        {dialog && (
          <div className="space-y-4 p-4 sm:p-5">
            <div className="flex items-center justify-between gap-3">
              <h3 id="judul-dialog-bukti-penghuni" className="text-xl font-semibold tracking-tight">
                {isProof ? 'Foto bukti piket' : 'Kirim foto bukti'}
              </h3>
              <Button variant="ghost" aria-label="Tutup dialog" disabled={pending} onClick={close}>
                <X size={18} aria-hidden="true" />
              </Button>
            </div>
            <p className="wrap-anywhere text-sm text-zinc-600">{dialog.schedule.tugas.nama_tugas}</p>
            {isProof ? (
              <BuktiPrivat scheduleId={dialog.schedule.id_jadwal} />
            ) : (
              <KirimBuktiForm pending={pending} error={error} clearError={clearError} onSubmit={upload} onClose={close} />
            )}
          </div>
        )}
      </Modal>
    </section>
  )
}
