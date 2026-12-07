import { Camera, Image, RefreshCw, X } from 'lucide-react'
import { useState } from 'react'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import BuktiPrivat from '../../components/common/BuktiPrivat.jsx'
import Button from '../../components/ui/Button.jsx'
import Modal from '../../components/ui/Modal.jsx'
import { getDashboard } from '../../services/dashboardService.js'
import { jadwalService } from '../../services/jadwalService.js'
import { awalMinggu, tanggalJakarta } from '../../utils/mingguPiket.js'
import { useApiAction } from '../../utils/useApiAction.js'
import JadwalPribadiList from './JadwalPribadiList.jsx'
import KirimBuktiForm from './KirimBuktiForm.jsx'

async function loadSchedules(signal) {
  const schedules = await jadwalService.list(signal)
  return schedules.sort((first, second) => second.tanggal_piket.localeCompare(first.tanggal_piket) || second.id_jadwal - first.id_jadwal)
}

async function loadHistory(signal) {
  const data = await getDashboard(signal)
  return data.riwayat_piket
}

function JadwalActions({ schedule, currentWeek, pending, onOpen }) {
  const unfinished = schedule.status_pengerjaan === 'belum_dikerjakan'
  const rejected = schedule.status_pengerjaan === 'ditolak'
  const active = awalMinggu(schedule.tanggal_piket) === currentWeek

  return (
    <div className="flex flex-wrap gap-2">
      {(rejected || (active && unfinished)) && (
        <Button disabled={pending} onClick={() => onOpen({ type: 'upload', schedule })}>
          <Camera size={16} aria-hidden="true" /> {rejected ? 'Kirim ulang bukti' : 'Kirim bukti'}
        </Button>
      )}
      {schedule.bukti_foto && (
        <Button variant="secondary" disabled={pending} onClick={() => onOpen({ type: 'proof', schedule })}>
          <Image size={16} aria-hidden="true" /> Lihat bukti
        </Button>
      )}
      {!active && unfinished && (
        <p className="text-sm text-slate-600">Piket dapat dikerjakan selama periode jadwal.</p>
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
  const currentWeek = awalMinggu(tanggalJakarta())

  function refresh(message = '') {
    clearError()
    setDialog(null)
    setNotice(message)
    if (!message) setVersion((current) => current + 1)
  }

  function open(nextDialog) {
    clearError()
    setDialog(nextDialog)
  }

  function close() {
    if (!pending) open(null)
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
    <section className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-xl font-semibold tracking-tight text-slate-900">{history ? 'Jadwal sebelumnya' : 'Jadwal pribadi'}</h2>
        <Button variant="secondary" disabled={pending} onClick={() => refresh()}>
          <RefreshCw size={16} aria-hidden="true" /> Muat ulang
        </Button>
      </div>
      {notice && <p role="status" className="rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-800">{notice}</p>}
      <ApiPreview key={history} refreshKey={version} load={history ? loadHistory : loadSchedules} cacheKey={history ? 'riwayat' : 'jadwal-penghuni'}>
        {(schedules) => (
          <JadwalPribadiList
            schedules={schedules}
            emptyMessage={history ? 'Anda belum memiliki riwayat piket.' : 'Anda belum memiliki jadwal piket.'}
            renderActions={(schedule) => (
              <JadwalActions schedule={schedule} currentWeek={currentWeek} pending={pending} onOpen={open} />
            )}
          />
        )}
      </ApiPreview>
      <Modal
        id="dialog-bukti-penghuni"
        open={dialog !== null}
        onClose={close}
        labelledBy="judul-dialog-bukti-penghuni"
        className="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl"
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
            <p className="wrap-anywhere text-sm text-slate-600">{dialog.schedule.tugas.nama_tugas}</p>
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
