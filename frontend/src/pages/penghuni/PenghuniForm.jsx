import { useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import { useApiAction } from '../../utils/useApiAction.js'

const fieldDefinitions = [
  { name: 'nama_penghuni', label: 'Nama penghuni' },
  { name: 'nomor_kamar', label: 'Nomor kamar' },
  { name: 'nomor_telepon', label: 'Nomor telepon', type: 'tel' },
]

function validate(data) {
  const errors = {}
  if (!data.nama_penghuni || Array.from(data.nama_penghuni).length > 100) {
    errors.nama_penghuni = 'Isi nama penghuni, maksimal 100 karakter.'
  }
  if (!data.nomor_kamar || Array.from(data.nomor_kamar).length > 20) {
    errors.nomor_kamar = 'Isi nomor kamar, maksimal 20 karakter.'
  }
  if (!/^\+?[0-9]{8,15}$/.test(data.nomor_telepon)) {
    errors.nomor_telepon = 'Masukkan 8–15 digit dengan tanda + opsional.'
  }
  return errors
}

export default function PenghuniForm({ resident, onSave, onClose }) {
  const { pending, error, run, clearError } = useApiAction()
  const [validation, setValidation] = useState({})
  const hasFieldErrors = fieldDefinitions.some(({ name }) => error?.fields?.[name])

  function submit(event) {
    event.preventDefault()
    if (pending) return

    const form = event.currentTarget
    const values = Object.fromEntries([...new FormData(form)].map(([name, value]) => [name, value.trim()]))
    const errors = validate(values)
    setValidation(errors)
    clearError()

    const first = Object.keys(errors)[0]
    if (first) {
      form.elements.namedItem(first)?.focus()
      return
    }
    run(() => onSave(values))
  }

  function change(event) {
    const { name } = event.target
    if (validation[name]) {
      setValidation((previous) => ({ ...previous, [name]: undefined }))
    }
    if (error) clearError()
  }

  return (
    <form className="space-y-4" noValidate aria-busy={pending} onSubmit={submit} onChange={change}>
      {fieldDefinitions.map(({ name, label, type }) => (
        <Input
          key={name}
          name={name}
          label={label}
          type={type}
          defaultValue={resident?.[name] ?? ''}
          error={validation[name] ?? error?.fields?.[name]?.join(' ')}
          disabled={pending}
          required
        />
      ))}
      <ApiFeedback pending={pending} error={hasFieldErrors ? null : error} loadingText="Menyimpan data penghuni…" />
      <div className="flex flex-wrap justify-end gap-2">
        <Button variant="secondary" onClick={onClose}>Batal</Button>
        <Button type="submit" disabled={pending}>Simpan</Button>
      </div>
    </form>
  )
}
