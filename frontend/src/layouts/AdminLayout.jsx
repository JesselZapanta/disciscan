import { useEffect, useState } from 'react'
import { Link, Outlet, useLocation } from 'react-router-dom'
import { LayoutDashboard, BarChart3, ShieldCheck, Users, UserCheck, ListChecks, DoorOpen, TriangleAlert, CalendarDays, GraduationCap, History, FileWarning, Settings, ChevronDown } from 'lucide-react'
import Logo from '../components/Logo.jsx'
import UserAvatar from '../components/UserAvatar.jsx'
import SignOutButton from '../components/SignOutButton.jsx'
import MobileBottomNav from '../components/MobileBottomNav.jsx'
import { useAuth } from '../contexts/AuthContext.jsx'
import { getPendingComplianceCount } from '../services/admin/compliance'
import { getPendingStudentViolationCount } from '../services/admin/studentViolations'
import { cn } from '@/lib/utils'

const settingsItems = [
  { label: 'User Accounts', path: '/admin/users', icon: Users },
  { label: 'Academic Year', path: '/admin/academic-years', icon: CalendarDays },
  { label: 'Violation Types', path: '/admin/violation-types', icon: ListChecks },
  { label: 'Rooms', path: '/admin/rooms', icon: DoorOpen },
  { label: 'Issues', path: '/admin/issues', icon: TriangleAlert },
]

const navItems = [
  { label: 'Dashboard', path: '/admin/dashboard', icon: LayoutDashboard },
  { label: 'Student Violations', path: '/admin/student-violations', icon: FileWarning },
  { label: 'Student Logs', path: '/admin/student-logs', icon: History },
  { label: 'Visitor Logs', path: '/admin/visitors', icon: UserCheck },
  { label: 'Students', path: '/admin/students', icon: GraduationCap },
  { label: 'Compliance', path: '/admin/compliance', icon: ShieldCheck },
  ...settingsItems,
  { label: 'Reports', path: '/admin/reports', icon: BarChart3 },
]

export default function AdminLayout() {
  const location = useLocation()
  const { user } = useAuth()
  const settingsPaths = settingsItems.map((item) => item.path)
  const settingsActive = settingsPaths.includes(location.pathname)
  const [settingsOpen, setSettingsOpen] = useState(settingsActive)
  const [pendingCompliances, setPendingCompliances] = useState(0)
  const [pendingViolations, setPendingViolations] = useState(0)

  const refreshPendingCompliances = () => {
    getPendingComplianceCount()
      .then((count) => setPendingCompliances(count))
      .catch(() => setPendingCompliances(0))
  }

  const refreshPendingViolations = () => {
    getPendingStudentViolationCount()
      .then((count) => setPendingViolations(count))
      .catch(() => setPendingViolations(0))
  }

  useEffect(() => {
    refreshPendingCompliances()
    refreshPendingViolations()
  }, [location.pathname])

  useEffect(() => {
    const onComplianceUpdated = () => refreshPendingCompliances()
    const onStudentViolationUpdated = () => refreshPendingViolations()
    window.addEventListener('compliance:updated', onComplianceUpdated)
    window.addEventListener('student-violation:updated', onStudentViolationUpdated)
    return () => {
      window.removeEventListener('compliance:updated', onComplianceUpdated)
      window.removeEventListener('student-violation:updated', onStudentViolationUpdated)
    }
  }, [])
  const mainItems = navItems.filter((item) => !settingsPaths.includes(item.path))
  const topItems = mainItems.filter((item) => item.path !== '/admin/reports')
  const reportsItem = mainItems.find((item) => item.path === '/admin/reports')

  return (
    <div className="h-dvh bg-background flex overflow-hidden print:block print:h-auto print:overflow-visible">
      <aside className="hidden lg:flex w-64 shrink-0 flex-col border-r border-border bg-card print:hidden">
        <div className="px-6 py-6 flex items-center gap-2.5 border-b border-border">
          <Link to="/" className="flex items-center gap-2.5">
            <Logo size={28} />
            <span className="font-mono font-bold tracking-widest text-sm">
              <span className="text-primary">DISCI</span>
              <span className="text-brand-green">SCAN</span>
            </span>
          </Link>
        </div>

        <nav className="flex-1 px-3 py-5 space-y-1 text-sm overflow-y-auto overflow-x-hidden">
          {topItems.map((item) => {
            const isActive = location.pathname === item.path
            const showComplianceBadge = item.path === '/admin/compliance' && pendingCompliances > 0
            const showViolationsBadge = item.path === '/admin/student-violations' && pendingViolations > 0
            const badgeCount = item.path === '/admin/compliance' ? pendingCompliances : pendingViolations

            return (
              <Link
                key={item.path}
                to={item.path}
                className={cn(
                  'flex items-center gap-3 px-3 py-2.5 rounded transition',
                  isActive
                    ? 'bg-secondary text-primary font-medium border border-border'
                    : 'text-muted-foreground hover:text-foreground hover:bg-secondary'
                )}
              >
                <item.icon className="h-4 w-4 shrink-0" />
                {item.label}
                {(showComplianceBadge || showViolationsBadge) && (
                  <span
                    className="ml-auto inline-flex items-center justify-center min-w-[20px] px-1.5 h-5 rounded-full bg-destructive text-white text-[10px] font-bold font-mono whitespace-nowrap"
                    aria-label={
                      item.path === '/admin/student-violations'
                        ? `${badgeCount} students with pending violations`
                        : `${badgeCount} pending compliance`
                    }
                  >
                    {badgeCount}
                  </span>
                )}
              </Link>
            )
          })}

          {/* Settings group */}
          <div>
            <button
              type="button"
              onClick={() => setSettingsOpen((v) => !v)}
              aria-expanded={settingsOpen}
              className={cn(
                'flex w-full items-center gap-3 px-3 py-2.5 rounded transition cursor-pointer',
                settingsActive
                  ? 'text-primary font-medium'
                  : 'text-muted-foreground hover:text-foreground hover:bg-secondary'
              )}
            >
              <Settings className="h-4 w-4 shrink-0" />
              Settings
              <ChevronDown
                className={cn(
                  'h-4 w-4 ml-auto shrink-0 transition-transform',
                  settingsOpen && 'rotate-180'
                )}
              />
            </button>

            {settingsOpen && (
              <div className="ml-4 mt-1 space-y-1 border-l border-border pl-2">
                {settingsItems.map((item) => {
                  const isActive = location.pathname === item.path

                  return (
                    <Link
                      key={item.path}
                      to={item.path}
                      className={cn(
                        'flex items-center gap-3 px-3 py-2 rounded transition',
                        isActive
                          ? 'bg-secondary text-primary font-medium border border-border'
                          : 'text-muted-foreground hover:text-foreground hover:bg-secondary'
                      )}
                    >
                      <item.icon className="h-4 w-4 shrink-0" />
                      {item.label}
                    </Link>
                  )
                })}
              </div>
            )}
          </div>

          {reportsItem && (
            <Link
              to={reportsItem.path}
              className={cn(
                'flex items-center gap-3 px-3 py-2.5 rounded transition',
                location.pathname === reportsItem.path
                  ? 'bg-secondary text-primary font-medium border border-border'
                  : 'text-muted-foreground hover:text-foreground hover:bg-secondary'
              )}
            >
              <reportsItem.icon className="h-4 w-4 shrink-0" />
              {reportsItem.label}
            </Link>
          )}
        </nav>

        <div className="px-3 py-5 border-t border-border space-y-2">
          <Link
            to="/admin/profile"
            className="flex items-center gap-3 px-3 py-2 rounded bg-secondary border border-transparent hover:border-border transition"
          >
            <UserAvatar user={user} className="w-8 h-8 rounded" textClassName="text-xs" />
            <div className="min-w-0">
              <div className="text-xs font-semibold text-foreground truncate">
                {user?.name || 'Admin'}
              </div>
              <div className="text-[10px] font-mono text-muted-foreground">
                {(user?.role || 'ADMIN').toUpperCase()}
              </div>
            </div>
          </Link>
          <SignOutButton />
        </div>
      </aside>

      <div className="flex flex-1 flex-col overflow-hidden min-w-0 print:overflow-visible">
        {/* Mobile-only header */}
        <header className="lg:hidden flex h-16 items-center justify-between gap-4 border-b border-border bg-background px-4 sm:px-6 print:hidden">
          <Link to="/" className="flex items-center gap-2">
            <Logo size={24} />
            <span className="text-sm font-semibold font-sans tracking-tight">
              <span className="text-primary">Disci</span>
              <span className="text-brand-green">Scan</span>
            </span>
          </Link>
        </header>

        <main className="flex-1 overflow-y-auto overflow-x-hidden dot-grid print:overflow-visible">
          <div className="mx-auto w-full max-w-[1400px] pb-16 lg:pb-0">
            <Outlet />
          </div>
        </main>
      </div>

      <div className="print:hidden">
        <MobileBottomNav
          items={navItems}
          visibleCount={4}
          renderFooter={(close) => (
            <>
              <Link
                to="/admin/profile"
                onClick={close}
                className="flex items-center gap-3 px-3 py-2 rounded bg-secondary border border-transparent hover:border-border transition"
              >
                <UserAvatar user={user} className="w-8 h-8 rounded" textClassName="text-xs" />
                <div className="min-w-0">
                  <div className="text-xs font-semibold text-foreground truncate">
                    {user?.name || 'Admin'}
                  </div>
                  <div className="text-[10px] font-mono text-muted-foreground">
                    {(user?.role || 'ADMIN').toUpperCase()}
                  </div>
                </div>
              </Link>
              <SignOutButton />
            </>
          )}
        />
      </div>
    </div>
  )
}
