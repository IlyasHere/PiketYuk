import ApiPreview from '../../components/common/ApiPreview.jsx'
import Card from '../../components/ui/Card.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { getDashboard } from '../../services/dashboardService.js'
import DashboardPengelola from './DashboardPengelola.jsx'

function DashboardSummary({ data }) {
  const statistics = [
    ['Jadwal minggu ini', data.total_jadwal],
    ['Belum dikerjakan', data.total_belum_dikerjakan],
    ['Sedang dikerjakan', data.total_sedang_dikerjakan],
    ['Selesai', data.total_selesai],
  ]

  return (
    <dl className="grid gap-3 min-[400px]:grid-cols-2 xl:grid-cols-4">
      {statistics.map(([label, value]) => (
        <Card key={label}>
          <dt className="text-sm font-medium text-zinc-600">{label}</dt>
          <dd className="mt-2 text-3xl font-semibold tracking-tight tabular-nums text-zinc-900">{value}</dd>
        </Card>
      ))}
    </dl>
  )
}

export default function DashboardPage() {
  const { user } = useAuth()

  return (
    <section className="space-y-4">
      <h2 className="text-2xl font-semibold tracking-tight">Ringkasan minggu ini</h2>
      <ApiPreview load={getDashboard}>
        {(data) => user.role === 'pengelola'
          ? <DashboardPengelola data={data} />
          : <DashboardSummary data={data} />}
      </ApiPreview>
    </section>
  )
}
