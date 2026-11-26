import { Link, Navigate, Outlet } from 'react-router'
import Card from '../components/ui/Card.jsx'
import { useAuth } from '../context/AuthContext.jsx'

export default function ProtectedRoute({ roles }) {
  const { user } = useAuth()

  if (!user) {
    return <Navigate to="/login" replace />
  }

  if (roles && !roles.includes(user.role)) {
    return (
      <Card className="space-y-3">
        <h2 className="text-xl font-semibold">Akses ditolak</h2>
        <p className="text-sm text-zinc-600">Anda tidak memiliki hak akses.</p>
        <Link className="inline-block text-sm font-medium underline underline-offset-4" to="/dashboard">Kembali ke dashboard</Link>
      </Card>
    )
  }

  return <Outlet />
}
