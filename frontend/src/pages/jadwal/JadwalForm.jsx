import { useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import { penghuniService } from '../../services/penghuniService.js'
import { tugasService } from '../../services/tugasService.js'
import { awalMinggu } from '../../utils/mingguPiket.js'
import PilihPeriodePiket from './PilihPeriodePiket.jsx'

function loadOptions(signal) {
  return Promise.all([penghuniService.list(signal), tugasService.list(signal)])
}

const fieldNames = ['id_penghuni', 'id_tugas', 'tanggal_piket']

function Fields({ residents, tasks, schedule, weekStart, pending, error, clearError, onSave, onClose }) {
  const [validation, setValidation] = useState({})
  const [period, setPeriod] = useState(() => awalMinggu(schedule?.tanggal_piket ?? weekStart))
  const hasFieldErrors = fieldNames.some((name) => error?.fields?.[name])

  function fieldError(name) {
    return validation[name] ?? error?.fields?.[name]?.join(' ')
  }

  function submit(event) {
    event.preventDefault()
    if (pending) return

    const form = event.currentTarget
    const data = new FormData(form)
    const tenantId = Number(data.get('id_penghuni'))
    const taskId = Number(data.get('id_tugas'))
    const errors = {}
    if (!residents.some(({ id_penghuni }) => id_penghuni === tenantId)) errors.id_penghuni = 'Pilih penghuni.'
    if (!tasks.some(({ id_tugas }) => id_tugas === taskId)) errors.id_tugas = 'Pilih tugas piket.'
    if (!period) errors.tanggal_piket = 'Pilih periode piket.'

    setValidation(errors)
    clearError()
    const first = Object.keys(errors)[0]
    if (first) {
      form.elements.namedItem(first).focus()
      return
    }
    onSave({ id_penghuni: tenantId, id_tugas: taskId, tanggal_piket: period })
  }

  function edit(name) {
    if (validation[name]) setValidation((current) => ({ ...current, [name]: undefined }))
    if (error) clearError()
  }

  return (
    <form className="space-y-4" noValidate aria-busy={pending} onSubmit={submit} onChange={(event) => edit(event.target.name)}>
      <Input
        as="select" name="id_penghuni" label="Penghuni" defaultValue={schedule?.id_penghuni ?? ''}
        error={fieldError('id_penghuni')} disabled={pending} required
      >
        <option value="">Pilih penghuni</option>
        {residents.map(({ id_penghuni, nama_penghuni, nomor_kamar }) => (
          <option key={id_penghuni} value={id_penghuni}>{nama_penghuni} (Kamar {nomor_kamar})</option>
        ))}
      </Input>
      <Input
        as="select" name="id_tugas" label="Tugas" defaultValue={schedule?.id_tugas ?? ''}
        error={fieldError('id_tugas')} disabled={pending} required
      >
        <option value="">Pilih tugas</option>
        {tasks.map(({ id_tugas, nama_tugas, lokasi_tugas }) => (
          <option key={id_tugas} value={id_tugas}>{nama_tugas} ({lokasi_tugas})</option>
        ))}
      </Input>
      <PilihPeriodePiket
        name="tanggal_piket" value={period}
        onChange={(start) => {
          setPeriod(start)
          edit('tanggal_piket')
        }}
        error={fieldError('tanggal_piket')} disabled={pending}
      />
      <p className="text-sm text-slate-600">Satu jadwal per penghuni dalam satu minggu (Senin–Minggu, WIB).</p>
      <ApiFeedback pending={pending} error={hasFieldErrors ? null : error} loadingText="Menyimpan jadwal…" />
      <div className="flex flex-wrap justify-end gap-2">
        <Button variant="secondary" onClick={onClose} disabled={pending}>Batal</Button>
        <Button type="submit" disabled={pending}>Simpan</Button>
      </div>
    </form>
  )
}

export default function JadwalForm(props) {
  return (
    <ApiPreview load={loadOptions} cacheKey="opsi-jadwal">
      {([residents, tasks]) => residents.length > 0 && tasks.length > 0 ? (
        <Fields {...props} residents={residents} tasks={tasks} />
      ) : (
        <p className="text-sm text-slate-600">Lengkapi data penghuni dan tugas piket sebelum menyimpan jadwal.</p>
      )}
    </ApiPreview>
  )
}
