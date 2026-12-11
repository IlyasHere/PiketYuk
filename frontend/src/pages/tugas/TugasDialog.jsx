import { X } from 'lucide-react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import Modal from '../../components/ui/Modal.jsx'
import { tugasService } from '../../services/tugasService.js'
import { useApiAction } from '../../utils/useApiAction.js'
import TugasForm from './TugasForm.jsx'

const titles = {
  create: 'Tambah tugas',
  edit: 'Edit tugas',
  remove: 'Hapus tugas',
}

export default function TugasDialog({ dialog, onClose, onChanged }) {
  const { pending, error, run, clearError } = useApiAction()

  function close() {
    if (pending) return
    clearError()
    onClose()
  }

  function save(values) {
    run(async () => {
      if (dialog.type === 'edit') {
        await tugasService.update(dialog.task.id_tugas, values)
        onChanged('Tugas piket berhasil diperbarui.')
      } else {
        await tugasService.create(values)
        onChanged('Tugas piket berhasil ditambahkan.')
      }
    })
  }

  function remove() {
    run(async () => {
      await tugasService.remove(dialog.task.id_tugas)
      onChanged('Tugas piket berhasil dihapus.')
    })
  }

  return (
    <Modal
      id="dialog-tugas"
      open={dialog !== null}
      onClose={close}
      labelledBy="judul-dialog-tugas"
      className="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl"
    >
      {dialog && (
        <div className="space-y-4 p-4 sm:p-5">
          <div className="flex items-center justify-between gap-3">
            <h2 id="judul-dialog-tugas" className="text-xl font-semibold tracking-tight">{titles[dialog.type]}</h2>
            <Button variant="ghost" aria-label="Tutup dialog" onClick={close} disabled={pending}>
              <X size={18} aria-hidden="true" />
            </Button>
          </div>
          {dialog.type === 'remove' ? (
            <div className="space-y-4" aria-busy={pending}>
              <p className="wrap-anywhere text-sm text-slate-700">Hapus tugas <strong>{dialog.task.nama_tugas}</strong>?</p>
              <ApiFeedback pending={pending} error={error} loadingText="Menghapus tugas…" />
              <div className="flex flex-wrap justify-end gap-2">
                <Button variant="secondary" onClick={close} disabled={pending}>Batal</Button>
                <Button onClick={remove} disabled={pending}>Hapus tugas</Button>
              </div>
            </div>
          ) : (
            <TugasForm task={dialog.task} pending={pending} error={error} onChange={clearError} onSave={save} onClose={close} />
          )}
        </div>
      )}
    </Modal>
  )
}
