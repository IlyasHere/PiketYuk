import { CalendarDays, ClipboardList, History, LayoutDashboard, LogOut, Menu, Users, X } from 'lucide-react'
import { Suspense, useEffect, useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router'
import ApiFeedback from '../components/common/ApiFeedback.jsx'
import Brand from '../components/common/Brand.jsx'
import Badge from '../components/ui/Badge.jsx'
import Button from '../components/ui/Button.jsx'
import Modal from '../components/ui/Modal.jsx'
import { useAuth } from '../context/AuthContext.jsx'
import { useApiAction } from '../utils/useApiAction.js'

function Sidebar({ entries, onNavigate }) {
  return (
    <nav className="space-y-1" aria-label="Navigasi utama">
      {entries.map(({ to, label, icon: Icon }) => (
        <NavLink
          key={to}
          to={to}
          end
          onClick={onNavigate}
          className={({ isActive }) =>
            `app-nav-link flex min-h-11 items-center gap-3 px-4 py-2.5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 ${isActive ? 'is-active' : ''}`
          }
        >
          <Icon className="shrink-0" size={18} aria-hidden="true" />
          {label}
        </NavLink>
      ))}
    </nav>
  )
}

export default function DashboardLayout() {
  const { user, logout } = useAuth()
  const { pending, error, run } = useApiAction()
  const { pathname } = useLocation()
  const [menuOpen, setMenuOpen] = useState(false)
  const isPengelola = user.role === 'pengelola'
  const displayName = user.nama?.replace(/\s+Contoh$/i, '')
  const roleLabel = isPengelola ? 'Pengelola' : 'Penghuni'
  const dashboardPath = `/${user.role}/dashboard`
  const entries = [
    { to: dashboardPath, label: 'Dashboard', icon: LayoutDashboard },
    ...(isPengelola ? [{ to: '/pengelola/penghuni', label: 'Data Penghuni', icon: Users }] : []),
    { to: '/tugas', label: 'Tugas Piket', icon: ClipboardList },
    { to: '/jadwal', label: 'Jadwal Piket', icon: CalendarDays },
    ...(!isPengelola ? [{ to: '/penghuni/riwayat', label: 'Riwayat Piket', icon: History }] : []),
  ]
  const title = pathname === dashboardPath
    ? `Dashboard ${roleLabel.toLowerCase()}`
    : entries.find(({ to }) => to === pathname)?.label ?? 'PiketYuk'

  useEffect(() => {
    const desktop = globalThis.matchMedia('(min-width: 64rem)')
    const closeOnDesktop = (event) => {
      if (event.matches) setMenuOpen(false)
    }
    desktop.addEventListener('change', closeOnDesktop)
    return () => desktop.removeEventListener('change', closeOnDesktop)
  }, [])

  const closeMenu = () => setMenuOpen(false)

  return (
    <div className="app-shell min-h-dvh text-slate-900 lg:grid lg:grid-cols-[17.5rem_minmax(0,1fr)]">
      <a
        href="#konten-utama"
        className="sr-only z-30 rounded-md bg-white px-3 py-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2"
      >
        Lewati ke konten
      </a>
      <aside className="app-sidebar sticky top-0 hidden h-dvh flex-col lg:flex">
        <div className="px-6 pt-7 pb-9"><Brand inverse /></div>
        <p className="app-sidebar-label px-7 pb-3">MENU UTAMA</p>
        <div className="min-h-0 flex-1 overflow-y-auto px-3"><Sidebar entries={entries} /></div>
        <div className="app-sidebar-profile mx-4 mb-5 flex items-center gap-3 rounded-2xl p-3">
          <span className="app-avatar">{displayName?.charAt(0).toUpperCase()}</span>
          <div className="min-w-0"><p className="truncate text-sm font-semibold text-white">{displayName}</p>
          <p className="mt-0.5 text-xs text-brand-100">{roleLabel}</p></div>
        </div>
      </aside>

      <Modal
        id="menu-dashboard"
        open={menuOpen}
        onClose={closeMenu}
        labelledBy="judul-menu-dashboard"
        className="mobile-menu fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-72 max-w-[85vw] border-y-0 border-l-0 p-0"
      >
        <div className="flex h-full flex-col">
          <div className="flex min-h-20 items-center justify-between gap-2 border-b border-slate-200 px-4">
            <h2 id="judul-menu-dashboard" className="sr-only">Menu PiketYuk</h2>
            <Brand />
            <Button variant="ghost" aria-label="Tutup menu" onClick={closeMenu}>
              <X size={19} aria-hidden="true" />
            </Button>
          </div>
          <div className="min-h-0 flex-1 overflow-y-auto p-3">
            <Sidebar entries={entries} onNavigate={closeMenu} />
          </div>
          <div className="border-t border-slate-200 px-4 py-4">
            <p className="truncate text-sm font-semibold text-slate-900">{displayName}</p>
            <p className="mt-1 text-xs font-medium text-slate-500">{roleLabel}</p>
          </div>
        </div>
      </Modal>

      <div className="min-w-0">
        <header className="app-topbar sticky top-0 z-10">
          <div className="mx-auto flex min-h-20 max-w-7xl items-center gap-3 px-4 sm:px-8 lg:px-10">
            <Button
              variant="ghost"
              className="shrink-0 lg:hidden"
              aria-label="Buka menu"
              aria-controls="menu-dashboard"
              aria-expanded={menuOpen}
              onClick={() => setMenuOpen(true)}
            >
              <Menu size={20} aria-hidden="true" />
            </Button>
            <div className="min-w-0 flex-1">
              <p className="hidden text-[11px] font-bold tracking-[0.18em] text-slate-500 uppercase sm:block">PiketYuk / {roleLabel}</p>
              <h1 className="truncate text-lg font-semibold tracking-tight sm:text-xl">{title}</h1>
            </div>
            <div className="hidden min-w-0 items-center gap-2 sm:flex">
              <span className="max-w-40 truncate text-sm font-medium">{displayName}</span>
              {displayName?.toLocaleLowerCase('id-ID') !== roleLabel.toLocaleLowerCase('id-ID') && <Badge>{roleLabel}</Badge>}
            </div>
            <Button variant="secondary" className="shrink-0" aria-label="Keluar" disabled={pending} onClick={() => run(logout)}>
              <LogOut size={17} aria-hidden="true" />
              <span className="hidden sm:inline">Keluar</span>
            </Button>
          </div>
        </header>

        <main id="konten-utama" tabIndex={-1} className="app-main mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-8 sm:py-9 lg:px-10">
          <ApiFeedback pending={pending} error={error} loadingText="Sedang keluar…" />
          <Suspense fallback={null}><Outlet /></Suspense>
        </main>
      </div>
    </div>
  )
}
