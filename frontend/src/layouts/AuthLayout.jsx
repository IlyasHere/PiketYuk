import { Suspense } from 'react'
import { Outlet, useLocation } from 'react-router'
import SweepHeadline from '../components/auth/SweepHeadline.jsx'
import Brand from '../components/common/Brand.jsx'
import Card from '../components/ui/Card.jsx'

export default function AuthLayout() {
  const { pathname } = useLocation()
  const isLogin = pathname === '/login'

  return (
    <main className="auth-shell min-h-dvh text-slate-900">
      <section className="auth-showcase" aria-label="PiketYuk">
        <Brand inverse />
        <div className="auth-showcase-content">
          <p className="auth-eyebrow">RUANG UNTUK KERJA SAMA</p>
          {isLogin ? <SweepHeadline /> : <h2>Piket bersama,<br />lebih tertata.</h2>}
          <p>Jadwal, tugas, dan bukti piket dalam satu tempat yang mudah diikuti setiap penghuni.</p>
          {!isLogin && (
            <div className="auth-illustration" aria-hidden="true">
              <div className="auth-illustration-line"><span /><span /><span /></div>
              <div className="auth-illustration-row"><span /><span /></div>
              <div className="auth-illustration-row"><span /><span /></div>
              <div className="auth-illustration-row"><span /><span /></div>
            </div>
          )}
        </div>
        <p className="auth-showcase-footer">PiketYuk · jadwal yang jelas untuk semua</p>
      </section>
      <section className="auth-form-panel">
        <div className="auth-mobile-brand"><Brand /></div>
        {isLogin && <div className="auth-mobile-sweep"><SweepHeadline /></div>}
        <Card className="auth-form-card">
          <Suspense fallback={null}><Outlet /></Suspense>
        </Card>
      </section>
    </main>
  )
}
