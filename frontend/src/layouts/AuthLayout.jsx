import { Suspense } from 'react'
import { Outlet } from 'react-router'
import Brand from '../components/common/Brand.jsx'
import Card from '../components/ui/Card.jsx'

export default function AuthLayout() {
  return (
    <main className="glass-canvas relative grid min-h-dvh place-items-center overflow-hidden px-4 py-8 text-slate-900">
      <div className="w-full max-w-md">
        <Card className="relative space-y-6 p-6 sm:p-8">
          <Brand />
          <Suspense fallback={null}><Outlet /></Suspense>
        </Card>
      </div>
    </main>
  )
}
