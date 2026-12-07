import ApiPreview from '../../components/common/ApiPreview.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { getDashboard } from '../../services/dashboardService.js'
import DashboardPengelola from './DashboardPengelola.jsx'
import DashboardPenghuni from './DashboardPenghuni.jsx'

export default function DashboardPage() {
  const { user } = useAuth()

  return (
    <section className="space-y-5">
      <h2 className="text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">Ringkasan minggu ini</h2>
      <ApiPreview load={getDashboard} cacheKey="dashboard">
        {(data) => user.role === 'pengelola'
          ? <DashboardPengelola data={data} />
          : <DashboardPenghuni data={data} />}
      </ApiPreview>
    </section>
  )
}
