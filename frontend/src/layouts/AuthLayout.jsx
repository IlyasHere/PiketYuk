import { Outlet } from 'react-router'
import Brand from '../components/common/Brand.jsx'
import Card from '../components/ui/Card.jsx'

export default function AuthLayout() {
  return (
    <main className="grid min-h-dvh place-items-center bg-zinc-50 px-4 py-8 text-zinc-900">
      <div className="w-full max-w-md">
        <Card className="space-y-6">
          <Brand />
          <Outlet />
        </Card>
      </div>
    </main>
  )
}
