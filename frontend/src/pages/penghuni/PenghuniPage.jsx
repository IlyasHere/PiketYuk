import { Eye, KeyRound, Pencil, Plus, Trash2, X } from 'lucide-react'
import { useCallback, useState } from 'react'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import { penghuniColumns } from '../../components/common/jadwalColumns.jsx'
import Badge from '../../components/ui/Badge.jsx'
import Button from '../../components/ui/Button.jsx'
import Card from '../../components/ui/Card.jsx'
import Input from '../../components/ui/Input.jsx'
import Modal from '../../components/ui/Modal.jsx'
import Table from '../../components/ui/Table.jsx'
import { penghuniService } from '../../services/penghuniService.js'
import { useApiAction } from '../../utils/useApiAction.js'
import KodeRegistrasi from './KodeRegistrasi.jsx'
import PenghuniForm from './PenghuniForm.jsx'

const dialogTitles = {
  create: 'Tambah penghuni',
  edit: 'Edit penghuni',
  detail: 'Detail penghuni',
  remove: 'Hapus penghuni',
  code: 'Kode registrasi',
}

function AccountStatus({ resident }) {
  return <Badge>{resident.status_akun === 'aktif' ? 'Akun aktif' : 'Belum terdaftar'}</Badge>
}

function DetailPenghuni({ resident }) {
  const load = useCallback((signal) => penghuniService.detail(resident.id_penghuni, signal), [resident.id_penghuni])

  return (
    <ApiPreview load={load} cacheKey={`penghuni-${resident.id_penghuni}`} initialData={resident}>
      {(data) => (
        <dl className="grid gap-3 text-sm sm:grid-cols-2">
          <div><dt className="text-slate-600">Nama penghuni</dt><dd className="break-words font-medium">{data.nama_penghuni}</dd></div>
          <div><dt className="text-slate-600">Nomor kamar</dt><dd className="break-words font-medium">{data.nomor_kamar}</dd></div>
          <div><dt className="text-slate-600">Nomor telepon</dt><dd className="font-medium">{data.nomor_telepon}</dd></div>
          <div><dt className="mb-1 text-slate-600">Status akun</dt><dd><AccountStatus resident={data} /></dd></div>
        </dl>
      )}
    </ApiPreview>
  )
}

function DeletePenghuni({ resident, onDelete, onClose }) {
  const { pending, error, run } = useApiAction()

  return (
    <div className="space-y-4">
      <p className="break-words text-sm text-slate-700">Hapus <strong>{resident.nama_penghuni}</strong> dari data penghuni?</p>
      <ApiFeedback pending={pending} error={error} loadingText="Menghapus penghuni…" />
      <div className="flex flex-wrap justify-end gap-2">
        <Button variant="secondary" onClick={onClose}>Batal</Button>
        <Button disabled={pending} onClick={() => run(onDelete)}>Hapus penghuni</Button>
      </div>
    </div>
  )
}

function RowActions({ resident, openDialog }) {
  const actions = [
    { type: 'detail', label: 'Lihat detail', icon: Eye },
    { type: 'edit', label: 'Edit', icon: Pencil },
    { type: 'remove', label: 'Hapus', icon: Trash2 },
  ]
  if (resident.status_akun !== 'aktif') {
    actions.push({ type: 'code', label: resident.kode_registrasi_aktif ? 'Buat ulang kode' : 'Buat kode', icon: KeyRound })
  }

  return (
    <div className="flex gap-1 rounded-lg border border-slate-100 bg-slate-50 p-0.5">
      {actions.map(({ type, label, icon: Icon }) => (
        <Button
          key={type}
          variant="ghost"
          title={label}
          aria-label={`${label} ${resident.nama_penghuni}`}
          onClick={() => openDialog({ type, resident })}
        >
          <Icon size={16} aria-hidden="true" />
        </Button>
      ))}
    </div>
  )
}

export default function PenghuniPage() {
  const [search, setSearch] = useState('')
  const [dialog, setDialog] = useState(null)
  const [version, setVersion] = useState(0)
  const [notice, setNotice] = useState('')
  const columns = [
    ...penghuniColumns,
    { key: 'nomor_telepon', label: 'Nomor telepon' },
    { key: 'status_akun', label: 'Status akun', render: (resident) => <AccountStatus resident={resident} /> },
    { key: 'aksi', label: 'Aksi', render: (resident) => <RowActions resident={resident} openDialog={setDialog} /> },
  ]

  function closeDialog() {
    setDialog((current) => current === dialog ? null : current)
  }

  function changed(message) {
    setVersion((current) => current + 1)
    setNotice(message)
  }

  async function save(values) {
    if (dialog.type === 'edit') {
      await penghuniService.update(dialog.resident.id_penghuni, values)
      changed('Data penghuni berhasil diperbarui.')
    } else {
      await penghuniService.create(values)
      changed('Penghuni berhasil ditambahkan.')
    }
    closeDialog()
  }

  async function remove() {
    await penghuniService.remove(dialog.resident.id_penghuni)
    changed('Penghuni berhasil dihapus.')
    closeDialog()
  }

  return (
    <Card className="space-y-5">
      <div className="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 pb-5">
        <div className="w-full max-w-sm flex-1 basis-48">
          <Input
            type="search"
            label="Cari penghuni"
            placeholder="Nama atau nomor kamar"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
          />
        </div>
        <Button onClick={() => setDialog({ type: 'create' })}>
          <Plus size={17} aria-hidden="true" /> Tambah penghuni
        </Button>
      </div>
      {notice && <p className="rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-800" role="status">{notice}</p>}
      <ApiPreview key={version} load={penghuniService.list} cacheKey="penghuni">
        {(data) => {
          const query = search.trim().toLocaleLowerCase('id-ID')
          const rows = data.filter(({ nama_penghuni, nomor_kamar }) =>
            nama_penghuni.toLocaleLowerCase('id-ID').includes(query) || nomor_kamar.toLocaleLowerCase('id-ID').includes(query))
          if (rows.length === 0) {
            return <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">{data.length ? 'Tidak ada penghuni yang cocok.' : 'Belum ada data penghuni.'}</p>
          }

          return <Table label="Data penghuni" columns={columns} rows={rows} rowKey="id_penghuni" />
        }}
      </ApiPreview>

      <Modal
        id="dialog-penghuni"
        open={dialog !== null}
        onClose={closeDialog}
        labelledBy="judul-dialog-penghuni"
        className="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl"
      >
        {dialog && (
          <div className="space-y-4 p-4 sm:p-5">
            <div className="flex items-center justify-between gap-3">
              <h2 id="judul-dialog-penghuni" className="text-xl font-semibold tracking-tight">{dialogTitles[dialog.type]}</h2>
              <Button variant="ghost" aria-label="Tutup dialog" onClick={closeDialog}>
                <X size={18} aria-hidden="true" />
              </Button>
            </div>
            {(dialog.type === 'create' || dialog.type === 'edit') &&
              <PenghuniForm resident={dialog.resident} onSave={save} onClose={closeDialog} />}
            {dialog.type === 'detail' && <DetailPenghuni resident={dialog.resident} />}
            {dialog.type === 'remove' && <DeletePenghuni resident={dialog.resident} onDelete={remove} onClose={closeDialog} />}
            {dialog.type === 'code' && (
              <KodeRegistrasi
                resident={dialog.resident}
                onChanged={() => changed('Kode registrasi berhasil dibuat.')}
                onClose={closeDialog}
              />
            )}
          </div>
        )}
      </Modal>
    </Card>
  )
}
