import Badge from '../ui/Badge.jsx'
import { formatTanggal } from '../../utils/formatTanggal.js'

export const statusLabels = {
  belum_dikerjakan: 'Belum dikerjakan',
  sedang_dikerjakan: 'Sedang dikerjakan',
  menunggu_verifikasi: 'Menunggu verifikasi',
  selesai: 'Selesai',
  ditolak: 'Ditolak',
}

export const jadwalColumns = [
  { key: 'tanggal_piket', label: 'Tanggal', render: ({ tanggal_piket }) => formatTanggal(tanggal_piket) },
  { key: 'tugas', label: 'Tugas', render: ({ tugas }) => tugas.nama_tugas },
  { key: 'penghuni', label: 'Penghuni', render: ({ penghuni }) => penghuni.nama_penghuni },
  {
    key: 'status_pengerjaan', label: 'Status',
    render: ({ status_pengerjaan }) => <Badge>{statusLabels[status_pengerjaan]}</Badge>,
  },
]

export const penghuniColumns = [
  { key: 'nama_penghuni', label: 'Nama penghuni' },
  { key: 'nomor_kamar', label: 'Nomor kamar' },
]
