import { useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'

const fields = [
  { name: 'nama_tugas', label: 'Nama tugas', max: 100 },
  { name: 'deskripsi_tugas', label: 'Deskripsi', max: 1000, as: 'textarea', rows: 4 },
  { name: 'lokasi_tugas', label: 'Lokasi', max: 100 },
]

export default function TugasForm({ task, pending, error, onChange, onSave, onClose }) {
  const [validation, setValidation] = useState({})
  const hasFieldErrors = fields.some(({ name }) => error?.fields?.[name])

  function submit(event) {
    event.preventDefault()
    if (pending) return

    const form = event.currentTarget
    const formData = new FormData(form)
    const values = {}
    const errors = {}

    for (const { name, label, max } of fields) {
      const value = formData.get(name).trim()
      values[name] = value
      if (!value) {
        errors[name] = `${label} wajib diisi.`
      } else if (Array.from(value).length > max) {
        errors[name] = `${label} maksimal ${max} karakter.`
      }
    }

    setValidation(errors)
    onChange()
    const first = Object.keys(errors)[0]
    if (first) {
      form.elements.namedItem(first).focus()
      return
    }
    onSave(values)
  }

  function edit(event) {
    const { name } = event.target
    if (validation[name]) {
      setValidation((current) => ({ ...current, [name]: undefined }))
    }
    if (error) onChange()
  }

  return (
    <form className="space-y-4" noValidate aria-busy={pending} onSubmit={submit} onChange={edit}>
      {fields.map(({ name, label, as, rows }) => (
        <Input
          key={name}
          name={name}
          label={label}
          as={as}
          rows={rows}
          defaultValue={task?.[name] ?? ''}
          error={validation[name] ?? error?.fields?.[name]?.join(' ')}
          disabled={pending}
          required
        />
      ))}
      <ApiFeedback pending={pending} error={hasFieldErrors ? null : error} loadingText="Menyimpan tugas…" />
      <div className="flex flex-wrap justify-end gap-2">
        <Button variant="secondary" onClick={onClose} disabled={pending}>Batal</Button>
        <Button type="submit" disabled={pending}>Simpan</Button>
      </div>
    </form>
  )
}
