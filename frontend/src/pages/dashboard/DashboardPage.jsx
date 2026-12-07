import ApiPreview from '../../components/common/ApiPreview.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { getDashboard } from '../../services/dashboardService.js'
import DashboardPengelola from './DashboardPengelola.jsx'
import DashboardPenghuni from './DashboardPenghuni.jsx'

export default function DashboardPage() {
  const { user } = useAuth()

  return (
    <section className="space-y-6">
      <div className="dashboard-hero">
        <p className="text-xs font-bold tracking-[0.18em] uppercase">IKHTISAR PIKET</p>
        <h2 className="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Ringkasan minggu ini</h2>
        <p className="mt-2 max-w-xl text-sm sm:text-base">Lihat perkembangan piket dan informasi penting dalam satu tampilan.</p>
      </div>
      <ApiPreview load={getDashboard} cacheKey="dashboard">
        {(data) => user.role === 'pengelola'
          ? <DashboardPengelola data={data} />
          : <DashboardPenghuni data={data} />}
      </ApiPreview>
    </section>
  )
}
