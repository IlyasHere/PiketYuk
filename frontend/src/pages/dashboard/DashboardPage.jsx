import ApiPreview from '../../components/common/ApiPreview.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { getDashboard } from '../../services/dashboardService.js'
import DashboardPengelola from './DashboardPengelola.jsx'
import DashboardPenghuni from './DashboardPenghuni.jsx'

export default function DashboardPage() {
  const { user } = useAuth()

  return (
    <section className="space-y-4">
      <h2 className="text-2xl font-semibold tracking-tight">Ringkasan minggu ini</h2>
      <ApiPreview load={getDashboard}>
        {(data) => user.role === 'pengelola'
          ? <DashboardPengelola data={data} />
          : <DashboardPenghuni data={data} />}
      </ApiPreview>
    </section>
  )
}
