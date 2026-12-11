import { Copy, KeyRound } from 'lucide-react'
import { useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import { penghuniService } from '../../services/penghuniService.js'
import { useApiAction } from '../../utils/useApiAction.js'

const expirationFormat = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta',
})

export default function KodeRegistrasi({ resident, onChanged, onClose }) {
  const [issued, setIssued] = useState(null)
  const [copyMessage, setCopyMessage] = useState('')
  const { pending, error, run } = useApiAction()
  const hasActiveCode = Boolean(issued) || resident.kode_registrasi_aktif

  function issue() {
    setCopyMessage('')
    run(async () => {
      setIssued(await penghuniService.issueRegistrationCode(resident.id_penghuni))
      onChanged()
    })
  }

  async function copy() {
    try {
      await globalThis.navigator.clipboard.writeText(issued.kode_registrasi)
      setCopyMessage('Kode berhasil disalin.')
    } catch {
      setCopyMessage('Pilih dan salin kode secara manual.')
    }
  }

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-700">
        Kode untuk <strong className="break-words">{resident.nama_penghuni}</strong> berlaku 7 hari dan hanya bisa dipakai sekali.
      </p>
      {issued && (
        <div className="space-y-3 rounded-xl border border-brand-100 bg-brand-50 p-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <output className="font-mono text-2xl font-bold tracking-wider text-brand-700 select-all" aria-label="Kode registrasi baru">
              {issued.kode_registrasi}
            </output>
            <Button variant="secondary" onClick={copy} disabled={pending}>
              <Copy size={16} aria-hidden="true" /> Salin kode
            </Button>
          </div>
          <p className="text-sm text-slate-600">Berlaku hingga {expirationFormat.format(new Date(issued.kedaluwarsa_pada))} WIB.</p>
          {copyMessage && <p className="text-sm text-slate-700" role="status">{copyMessage}</p>}
        </div>
      )}
      {hasActiveCode && <p className="text-sm text-slate-600">Membuat ulang kode langsung menonaktifkan kode sebelumnya.</p>}
      <ApiFeedback pending={pending} error={error} loadingText="Membuat kode registrasi…" />
      <div className="flex flex-wrap justify-end gap-2">
        <Button variant="secondary" onClick={onClose}>Tutup</Button>
        <Button onClick={issue} disabled={pending}>
          <KeyRound size={16} aria-hidden="true" />
          {hasActiveCode ? 'Buat ulang kode' : 'Buat kode'}
        </Button>
      </div>
    </div>
  )
}
