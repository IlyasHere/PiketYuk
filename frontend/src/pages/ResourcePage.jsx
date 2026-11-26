import ApiPreview from '../components/common/ApiPreview.jsx'
import { jadwalColumns } from '../components/common/jadwalColumns.jsx'
import Card from '../components/ui/Card.jsx'
import Table from '../components/ui/Table.jsx'
import { jadwalService } from '../services/jadwalService.js'
import { tugasService } from '../services/tugasService.js'

const previewLimit = 5

const taskColumns = [
  { key: 'nama_tugas', label: 'Nama tugas' },
  { key: 'lokasi_tugas', label: 'Lokasi' },
]

function ResourcePage({ label, load, columns, rowKey }) {
  return (
    <Card className="space-y-4">
      <h2 className="text-xl font-semibold tracking-tight">Pratinjau {label.toLowerCase()}</h2>
      <ApiPreview load={load}>
        {(data) => data.length === 0 ? (
          <p className="text-sm text-zinc-600">Belum ada data.</p>
        ) : (
          <>
            {data.length > previewLimit && (
              <p className="text-sm text-zinc-600">Menampilkan {previewLimit} dari {data.length} data.</p>
            )}
            <Table label={label} columns={columns} rowKey={rowKey} rows={data.slice(0, previewLimit)} />
          </>
        )}
      </ApiPreview>
    </Card>
  )
}

export function TugasPage() {
  return <ResourcePage label="Tugas piket" load={tugasService.list} columns={taskColumns} rowKey="id_tugas" />
}

export function JadwalPage() {
  return <ResourcePage label="Jadwal piket" load={jadwalService.list} columns={jadwalColumns} rowKey="id_jadwal" />
}
