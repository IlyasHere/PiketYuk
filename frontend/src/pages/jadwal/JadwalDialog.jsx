import { X } from 'lucide-react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import Modal from '../../components/ui/Modal.jsx'
import { jadwalService } from '../../services/jadwalService.js'
import { formatPeriode } from '../../utils/formatTanggal.js'
import { useApiAction } from '../../utils/useApiAction.js'
import BuktiJadwal from './BuktiJadwal.jsx'
import JadwalForm from './JadwalForm.jsx'

const titles = {
  create: 'Tambah jadwal',
  edit: 'Edit jadwal',
  remove: 'Hapus jadwal',
  proof: 'Bukti piket',
}

export default function JadwalDialog({ dialog, weekStart, onClose, onChanged }) {
  const { pending, error, run, clearError } = useApiAction()
  const schedule = dialog?.schedule

  function close() {
    if (pending) return
    clearError()
    onClose()
  }

  function save(values) {
    run(async () => {
      if (schedule) {
        const updated = await jadwalService.update(schedule.id_jadwal, values)
        onChanged('Jadwal piket berhasil diperbarui.', updated.tanggal_piket)
      } else {
        const created = await jadwalService.create(values)
        onChanged('Jadwal piket berhasil ditambahkan.', created.tanggal_piket)
      }
    })
  }

  function remove() {
    run(async () => {
      await jadwalService.remove(schedule.id_jadwal)
      onChanged('Jadwal piket berhasil dihapus.')
    })
  }

  function decide(decision, note) {
    run(async () => {
      await jadwalService.verifyEvidence(schedule.id_jadwal, decision, schedule.versi_bukti, note)
      onChanged(decision === 'setujui' ? 'Bukti piket disetujui.' : 'Bukti piket ditolak.')
    })
  }

  function reload() {
    clearError()
    onChanged()
  }

  return (
    <Modal
      id="dialog-jadwal"
      open={dialog !== null}
      onClose={close}
      labelledBy="judul-dialog-jadwal"
      className="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl"
    >
      {dialog && (
        <div className="space-y-4 p-4 sm:p-5">
          <div className="flex items-center justify-between gap-3">
            <h2 id="judul-dialog-jadwal" className="text-xl font-semibold tracking-tight">{titles[dialog.type]}</h2>
            <Button variant="ghost" aria-label="Tutup dialog" onClick={close} disabled={pending}>
              <X size={18} aria-hidden="true" />
            </Button>
          </div>
          {(dialog.type === 'create' || dialog.type === 'edit') && (
            <JadwalForm
              schedule={schedule} weekStart={weekStart} pending={pending} error={error}
              clearError={clearError} onSave={save} onClose={close}
            />
          )}
          {dialog.type === 'remove' && (
            <div className="space-y-4" aria-busy={pending}>
              <p className="wrap-anywhere text-sm text-slate-700">
                Hapus jadwal <strong>{schedule.penghuni.nama_penghuni}</strong> untuk periode {formatPeriode(schedule.tanggal_piket)}?
                {schedule.bukti_foto && ' Foto bukti juga akan dihapus.'}
              </p>
              <ApiFeedback pending={pending} error={error} loadingText="Menghapus jadwal…" />
              <div className="flex flex-wrap justify-end gap-2">
                <Button variant="secondary" onClick={close} disabled={pending}>Batal</Button>
                <Button onClick={remove} disabled={pending}>Hapus jadwal</Button>
              </div>
            </div>
          )}
          {dialog.type === 'proof' && (
            <BuktiJadwal
              schedule={schedule} pending={pending} error={error} clearError={clearError}
              onDecide={decide} onReload={reload}
            />
          )}
        </div>
      )}
    </Modal>
  )
}
