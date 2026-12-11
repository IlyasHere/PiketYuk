import { Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import ApiPreview from '../../components/common/ApiPreview.jsx'
import Button from '../../components/ui/Button.jsx'
import Card from '../../components/ui/Card.jsx'
import Input from '../../components/ui/Input.jsx'
import Table from '../../components/ui/Table.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { tugasService } from '../../services/tugasService.js'
import TugasDialog from './TugasDialog.jsx'

const taskColumns = [
  {
    key: 'nama_tugas',
    label: 'Nama tugas',
    render: (task) => <p className="w-40 max-w-full wrap-anywhere font-semibold text-slate-900">{task.nama_tugas}</p>,
  },
  {
    key: 'deskripsi_tugas',
    label: 'Deskripsi',
    render: (task) => <p className="w-52 max-w-full wrap-anywhere whitespace-pre-wrap text-slate-600 sm:w-72">{task.deskripsi_tugas}</p>,
  },
  {
    key: 'lokasi_tugas',
    label: 'Lokasi',
    render: (task) => <p className="w-32 max-w-full wrap-anywhere">{task.lokasi_tugas}</p>,
  },
]

function TaskActions({ task, openDialog }) {
  return (
    <div className="flex gap-1 rounded-lg border border-slate-100 bg-slate-50 p-0.5">
      <Button
        variant="ghost"
        title="Edit tugas"
        aria-label={`Edit ${task.nama_tugas}`}
        onClick={() => openDialog({ type: 'edit', task })}
      >
        <Pencil size={16} aria-hidden="true" />
      </Button>
      <Button
        variant="ghost"
        title="Hapus tugas"
        aria-label={`Hapus ${task.nama_tugas}`}
        onClick={() => openDialog({ type: 'remove', task })}
      >
        <Trash2 size={16} aria-hidden="true" />
      </Button>
    </div>
  )
}

export default function TugasPage() {
  const { user } = useAuth()
  const canManage = user.role === 'pengelola'
  const [search, setSearch] = useState('')
  const [dialog, setDialog] = useState(null)
  const [version, setVersion] = useState(0)
  const [notice, setNotice] = useState('')
  const columns = canManage
    ? [...taskColumns, { key: 'aksi', label: 'Aksi', render: (task) => <TaskActions task={task} openDialog={setDialog} /> }]
    : taskColumns
  const query = search.trim().toLocaleLowerCase('id-ID')

  function changed(message) {
    setDialog(null)
    setNotice(message)
    setVersion((current) => current + 1)
  }

  return (
    <Card className="space-y-5">
      {canManage && (
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 pb-5">
          <div className="w-full max-w-sm flex-1 basis-52">
            <Input
              type="search"
              label="Cari tugas"
              placeholder="Nama, deskripsi, atau lokasi"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
          </div>
          <Button onClick={() => setDialog({ type: 'create' })}>
            <Plus size={17} aria-hidden="true" /> Tambah tugas
          </Button>
        </div>
      )}
      {notice && <p className="rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-800" role="status">{notice}</p>}
      <ApiPreview key={version} load={tugasService.list} cacheKey="tugas">
        {(tasks) => {
          const rows = tasks.filter((task) => taskColumns.some(({ key }) =>
            task[key].toLocaleLowerCase('id-ID').includes(query)))

          if (rows.length === 0) {
            return (
              <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                {tasks.length ? 'Tidak ada tugas yang cocok.' : 'Belum ada tugas piket.'}
              </p>
            )
          }

          return <Table label="Daftar tugas piket" columns={columns} rows={rows} rowKey="id_tugas" />
        }}
      </ApiPreview>
      {canManage && <TugasDialog dialog={dialog} onClose={() => setDialog(null)} onChanged={changed} />}
    </Card>
  )
}
