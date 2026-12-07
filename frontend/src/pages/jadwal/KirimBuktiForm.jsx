import { useRef, useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import FotoBukti from '../../components/common/FotoBukti.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'

const maxBytes = 2 * 1024 * 1024
const photoTypes = ['image/jpeg', 'image/png']

function validate(photo) {
  const allowedType = photo.type ? photoTypes.includes(photo.type) : /\.(jpe?g|png)$/i.test(photo.name)
  if (!allowedType || !photo.size) return 'Pilih satu foto JPG, JPEG, atau PNG yang valid.'
  if (photo.size > maxBytes) return 'Ukuran foto maksimal 2 MB.'
  return ''
}

export default function KirimBuktiForm({ pending, error, clearError, onSubmit, onClose }) {
  const [photo, setPhoto] = useState(null)
  const [readyPhoto, setReadyPhoto] = useState(null)
  const [validation, setValidation] = useState('')
  const submitting = useRef(false)
  const fieldError = error?.fields?.bukti_foto?.join(' ')
  const canSubmit = !pending && photo !== null && photo === readyPhoto

  function selectPhoto(event) {
    const selected = event.target.files[0]
    const warning = selected ? validate(selected) : ''
    if (warning) event.target.value = ''
    setPhoto(warning ? null : selected ?? null)
    setReadyPhoto(null)
    setValidation(warning)
    clearError()
  }

  async function submit(event) {
    event.preventDefault()
    if (!canSubmit || submitting.current) return

    submitting.current = true
    try {
      await onSubmit(photo)
    } finally {
      submitting.current = false
    }
  }

  return (
    <form className="space-y-4" noValidate onSubmit={submit} aria-busy={pending}>
      <Input
        label={photo ? 'Ganti foto' : 'Pilih foto'}
        type="file"
        name="bukti_foto"
        accept="image/jpeg,image/png,.jpg,.jpeg,.png"
        error={validation || fieldError}
        onChange={selectPhoto}
        disabled={pending}
        required
      />
      <p className="text-sm text-slate-600">JPG, JPEG, atau PNG. Ukuran maksimal 2 MB.</p>
      {photo && (
        <FotoBukti blob={photo} alt="Pratinjau foto bukti" onReady={(ready) => setReadyPhoto(ready ? photo : null)} />
      )}
      <ApiFeedback pending={pending} error={fieldError ? null : error} loadingText="Mengirim foto bukti…" />
      <div className="flex flex-wrap justify-end gap-2">
        <Button variant="secondary" disabled={pending} onClick={onClose}>Batal</Button>
        <Button type="submit" disabled={!canSubmit}>Kirim foto</Button>
      </div>
    </form>
  )
}
