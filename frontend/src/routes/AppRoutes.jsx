import { Link, Navigate, Outlet, Route, Routes } from 'react-router'
import ApiFeedback from '../components/common/ApiFeedback.jsx'
import Button from '../components/ui/Button.jsx'
import { useAuth } from '../context/AuthContext.jsx'
import AuthLayout from '../layouts/AuthLayout.jsx'
import DashboardLayout from '../layouts/DashboardLayout.jsx'
import LoginPage from '../pages/auth/LoginPage.jsx'
import RegisterPage from '../pages/auth/RegisterPage.jsx'
import DashboardPage from '../pages/dashboard/DashboardPage.jsx'
import JadwalPengelolaPage from '../pages/jadwal/JadwalPengelolaPage.jsx'
import JadwalPenghuniPage from '../pages/jadwal/JadwalPenghuniPage.jsx'
import PenghuniPage from '../pages/penghuni/PenghuniPage.jsx'
import TugasPage from '../pages/tugas/TugasPage.jsx'
import ProtectedRoute from './ProtectedRoute.jsx'

function CheckSession() {
  const { checkingSession, sessionError, refreshSession } = useAuth()
  if (checkingSession || sessionError) {
    return (
      <main className="mx-auto max-w-md space-y-4 px-4 py-8">
        <ApiFeedback pending={checkingSession} error={sessionError} loadingText="Memeriksa sesi…" />
        {sessionError && <Button variant="secondary" onClick={() => refreshSession()}>Coba lagi</Button>}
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
  )
}
