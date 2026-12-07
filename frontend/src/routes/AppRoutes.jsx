import { lazy, Suspense } from 'react'
import { Link, Navigate, Outlet, Route, Routes } from 'react-router'
import ApiFeedback from '../components/common/ApiFeedback.jsx'
import Button from '../components/ui/Button.jsx'
import { useAuth } from '../context/AuthContext.jsx'
import ProtectedRoute from './ProtectedRoute.jsx'

const loadAuthLayout = () => import('../layouts/AuthLayout.jsx')
const loadDashboardLayout = () => import('../layouts/DashboardLayout.jsx')
const loadLogin = () => import('../pages/auth/LoginPage.jsx')
const loadRegister = () => import('../pages/auth/RegisterPage.jsx')
const loadDashboard = () => import('../pages/dashboard/DashboardPage.jsx')
const loadJadwalPengelola = () => import('../pages/jadwal/JadwalPengelolaPage.jsx')
const loadJadwalPenghuni = () => import('../pages/jadwal/JadwalPenghuniPage.jsx')
const loadPenghuni = () => import('../pages/penghuni/PenghuniPage.jsx')
const loadTugas = () => import('../pages/tugas/TugasPage.jsx')

const AuthLayout = lazy(loadAuthLayout)
const DashboardLayout = lazy(loadDashboardLayout)
const LoginPage = lazy(loadLogin)
const RegisterPage = lazy(loadRegister)
const DashboardPage = lazy(loadDashboard)
const JadwalPengelolaPage = lazy(loadJadwalPengelola)
const JadwalPenghuniPage = lazy(loadJadwalPenghuni)
const PenghuniPage = lazy(loadPenghuni)
const TugasPage = lazy(loadTugas)

const initialPath = globalThis.location?.pathname
const initialPages = {
  '/login': [loadAuthLayout, loadLogin],
  '/register': [loadAuthLayout, loadRegister],
  '/': [loadAuthLayout, loadLogin],
  '/dashboard': [loadDashboardLayout, loadDashboard],
  '/pengelola/dashboard': [loadDashboardLayout, loadDashboard],
  '/penghuni/dashboard': [loadDashboardLayout, loadDashboard],
  '/pengelola/penghuni': [loadDashboardLayout, loadPenghuni],
  '/tugas': [loadDashboardLayout, loadTugas],
  '/jadwal': [loadDashboardLayout, loadJadwalPengelola, loadJadwalPenghuni],
  '/penghuni/riwayat': [loadDashboardLayout, loadJadwalPenghuni],
}
initialPages[initialPath]?.forEach((load) => { void load().catch(() => {}) })

function PageLoading() {
  return <main className="mx-auto max-w-md px-4 py-8"><ApiFeedback pending={true} loadingText="Memuat halaman…" /></main>
}

function CheckSession() {
  const { checkingSession, sessionError, refreshSession } = useAuth()
  if (checkingSession) return <PageLoading />
  if (sessionError) {
    return (
      <main className="mx-auto max-w-md space-y-4 px-4 py-8">
        <ApiFeedback pending={false} error={sessionError} />
        <Button variant="secondary" onClick={() => refreshSession()}>Coba lagi</Button>
      </main>
    )
  }

  return <Outlet />
}

function GuestRoute() {
  const { user } = useAuth()
  return user ? <Navigate to="/dashboard" replace /> : <Outlet />
}

function DashboardRedirect() {
  const { user } = useAuth()
  return <Navigate to={user ? `/${user.role}/dashboard` : '/login'} replace />
}

function JadwalRoute() {
  const { user } = useAuth()
  return user.role === 'pengelola' ? <JadwalPengelolaPage /> : <JadwalPenghuniPage />
}

function NotFound() {
  return (
    <main className="mx-auto max-w-md space-y-4 px-4 py-8">
      <h1 className="text-xl font-semibold">Halaman tidak ditemukan</h1>
      <Link className="underline underline-offset-4" to="/">Kembali ke awal</Link>
    </main>
  )
}

export default function AppRoutes() {
  return (
    <Suspense fallback={<PageLoading />}>
      <Routes>
        <Route element={<CheckSession />}>
          <Route index element={<DashboardRedirect />} />
          <Route path="dashboard" element={<DashboardRedirect />} />
          <Route element={<GuestRoute />}>
            <Route element={<AuthLayout />}>
              <Route path="login" element={<LoginPage />} />
              <Route path="register" element={<RegisterPage />} />
            </Route>
          </Route>
          <Route element={<ProtectedRoute />}>
            <Route element={<DashboardLayout />}>
              <Route path="tugas" element={<TugasPage />} />
              <Route path="jadwal" element={<JadwalRoute />} />
              <Route element={<ProtectedRoute roles={['pengelola']} />}>
                <Route path="pengelola/dashboard" element={<DashboardPage />} />
                <Route path="pengelola/penghuni" element={<PenghuniPage />} />
              </Route>
              <Route element={<ProtectedRoute roles={['penghuni']} />}>
                <Route path="penghuni/dashboard" element={<DashboardPage />} />
                <Route path="penghuni/riwayat" element={<JadwalPenghuniPage history />} />
              </Route>
            </Route>
          </Route>
          <Route path="*" element={<NotFound />} />
        </Route>
      </Routes>
    </Suspense>
  )
}
