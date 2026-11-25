import { useEffect, useMemo, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import {
  ArrowLeft,
  CalendarDays,
  Clock,
  GraduationCap,
  Loader2,
  LogIn,
  LogOut,
  Phone,
  TriangleAlert,
} from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Calendar } from '@/components/ui/calendar'
import { cn } from '@/lib/utils'
import { formatTime } from '../../../utils/datetime.js'
import { getStudentLogs } from '../../../services/admin/studentLogs'

function parseApiDate(dateString) {
  return new Date(`${dateString}T00:00:00`)
}

function toApiDate(date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function formatDay(date) {
  return date.toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
    year: 'numeric',
  })
}

function initialsOf(student) {
  const initials = [student.firstname, student.middlename, student.lastname]
    .filter(Boolean)
    .map((part) => part.charAt(0))
    .join('')
    .toUpperCase()
  return initials || 'ST'
}

export default function StudentLogDetail() {
  const navigate = useNavigate()
  const { id } = useParams()
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [selectedDate, setSelectedDate] = useState(null)
  const [calendarMonth, setCalendarMonth] = useState(new Date())

  useEffect(() => {
    let cancelled = false
    setLoading(true)
    setError('')
    getStudentLogs(id)
      .then((res) => {
        if (cancelled) return
        setData(res)
        const latestDay = res.days?.[0]
        if (latestDay) {
          const latestDate = parseApiDate(latestDay.date)
          setSelectedDate(latestDate)
          setCalendarMonth(new Date(latestDate.getFullYear(), latestDate.getMonth(), 1))
        } else {
          setSelectedDate(null)
        }
      })
      .catch(() => {
        if (cancelled) return
        setError('Failed to load the student logs.')
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })

    return () => {
      cancelled = true
    }
  }, [id])

  const student = data?.student
  const days = useMemo(() => data?.days || [], [data])

  const logDates = useMemo(() => days.map((day) => parseApiDate(day.date)), [days])
  const dayKeySet = useMemo(() => new Set(days.map((day) => day.date)), [days])
  const totalScans = useMemo(() => days.reduce((sum, day) => sum + day.total, 0), [days])

  const selectedDay = useMemo(
    () => (selectedDate ? days.find((day) => day.date === toApiDate(selectedDate)) : null),
    [days, selectedDate]
  )

  const selectedLogs = useMemo(
    () =>
      selectedDay
        ? [...selectedDay.logs].sort((a, b) => new Date(a.time) - new Date(b.time))
        : [],
    [selectedDay]
  )

  const selectedIns = selectedLogs.filter((log) => log.type === 'in').length
  const selectedOuts = selectedLogs.length - selectedIns

  function handleSelectDate(date) {
    if (!date) return
    setSelectedDate(date)
    setCalendarMonth(new Date(date.getFullYear(), date.getMonth(), 1))
  }

  return (
    <div className="min-h-full">
      <header className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-4 sm:px-6 sm:py-5 lg:px-10">
        <div>
          <div className="text-[11px] font-mono uppercase tracking-widest">
            <span className="text-primary">Admin</span>
            <span className="text-muted-foreground"> / </span>
            <button
              type="button"
              onClick={() => navigate('/admin/student-logs')}
              className="text-brand-green hover:underline"
            >
              Student Logs
            </button>
          </div>
          <h1 className="mt-1 text-xl font-bold text-foreground sm:text-2xl">Student attendance</h1>
          <p className="mt-1 text-sm text-muted-foreground">
            Select a date on the calendar to view that day's time in and time out records.
          </p>
        </div>
        <Button
          variant="outline"
          onClick={() => navigate('/admin/student-logs')}
          className="min-h-11 gap-2 rounded px-3 py-2 text-xs font-mono font-bold text-foreground hover:border-primary hover:text-primary sm:px-4 sm:py-2.5"
        >
          <ArrowLeft className="size-4" />
          <span className="hidden sm:inline">Back to student logs</span>
          <span className="sm:hidden">Back</span>
        </Button>
      </header>

      <div className="px-4 py-5 sm:px-6 sm:py-8 lg:px-10">
        {loading ? (
          <div className="flex flex-col items-center justify-center gap-3 rounded-xl border border-border bg-card p-12">
            <Loader2 className="size-6 animate-spin text-brand-green" />
            <span className="text-[11px] font-mono tracking-widest text-muted-foreground">
              LOADING ATTENDANCE…
            </span>
          </div>
        ) : error || !student ? (
          <div className="flex flex-col items-center justify-center rounded-xl border border-status-flagged/30 bg-status-flagged/5 p-12 text-center">
            <div className="flex size-14 items-center justify-center rounded-2xl bg-status-flagged/10">
              <TriangleAlert className="size-7 text-status-flagged" />
            </div>
            <h2 className="mt-4 text-base font-semibold text-status-flagged">Load failed</h2>
            <p className="mt-1 max-w-sm text-sm text-muted-foreground">
              {error || 'Student not found.'}
            </p>
            <Button
              type="button"
              onClick={() => navigate('/admin/student-logs')}
              className="mt-5 min-h-11 rounded-xl text-xs font-mono font-bold"
            >
              <ArrowLeft className="size-4" /> BACK TO STUDENT LOGS
            </Button>
          </div>
        ) : (
          <div className="space-y-5">
            <section className="rounded-xl border border-border bg-card p-4 sm:p-5">
              <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex min-w-0 items-center gap-3">
                  <div className="flex size-12 shrink-0 items-center justify-center rounded-xl border border-border bg-secondary text-sm font-mono font-bold text-muted-foreground sm:size-14 sm:text-base">
                    {initialsOf(student)}
                  </div>
                  <div className="min-w-0">
                    <h2 className="truncate text-lg font-semibold text-foreground sm:text-xl">
                      {student.name}
                    </h2>
                    <p className="mt-0.5 font-mono text-[11px] text-muted-foreground sm:text-xs">
                      {student.id_number}
                    </p>
                  </div>
                </div>

                <div className="flex flex-wrap gap-2">
                  <span className="inline-flex max-w-full items-center gap-1.5 rounded-full border border-border bg-secondary/60 px-2.5 py-1 text-[10px] font-mono text-muted-foreground">
                    <GraduationCap className="size-3 shrink-0" />
                    <span className="truncate">{student.program_and_year || '—'}</span>
                  </span>
                  <span className="inline-flex max-w-full items-center gap-1.5 rounded-full border border-border bg-secondary/60 px-2.5 py-1 text-[10px] font-mono text-muted-foreground">
                    <CalendarDays className="size-3 shrink-0" />
                    <span className="truncate">{student.academic_year?.description || '—'}</span>
                  </span>
                </div>
              </div>

              <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-border pt-3 text-[11px] font-mono text-muted-foreground">
                <span className="inline-flex items-center gap-1.5">
                  <Phone className="size-3.5 shrink-0" />
                  {student.contact_no || '—'}
                </span>
                <span>{days.length} days with logs</span>
                <span>{totalScans} total scans</span>
              </div>
            </section>

            {days.length === 0 ? (
              <div className="flex flex-col items-center justify-center rounded-xl border border-border bg-card p-12 text-center">
                <div className="flex size-14 items-center justify-center rounded-2xl bg-secondary">
                  <Clock className="size-7 text-muted-foreground" />
                </div>
                <h2 className="mt-4 text-base font-semibold text-foreground">No attendance records yet</h2>
                <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                  This student has no check in or check out scans. Records appear when a guard scans
                  the student QR at the gate.
                </p>
              </div>
            ) : (
              <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
                <section className="overflow-hidden rounded-xl border border-border bg-card">
                  <div className="border-b border-border p-4">
                    <h2 className="text-base font-semibold text-foreground">Attendance calendar</h2>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                      Dates with scans are highlighted.
                    </p>
                  </div>
                  <div className="flex justify-center p-3 sm:p-4">
                    <Calendar
                      mode="single"
                      selected={selectedDate}
                      onSelect={handleSelectDate}
                      month={calendarMonth}
                      onMonthChange={setCalendarMonth}
                      disabled={(date) => !dayKeySet.has(toApiDate(date))}
                      modifiers={{ hasLogs: logDates }}
                      modifiersClassNames={{
                        hasLogs:
                          '[&_button]:font-bold [&_button]:text-primary [&_button]:ring-1 [&_button]:ring-primary/30',
                      }}
                      className="rounded-lg border border-border bg-background [--cell-size:--spacing(8)] sm:[--cell-size:--spacing(9)]"
                    />
                  </div>
                  <div className="flex items-center justify-between gap-2 border-t border-border px-4 py-3 text-[10px] font-mono text-muted-foreground">
                    <span className="inline-flex items-center gap-1.5">
                      <CalendarDays className="size-3 text-primary" />
                      Highlighted dates have scans
                    </span>
                    <span>{days.length} days</span>
                  </div>
                </section>

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                  <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-4">
                    <div className="min-w-0">
                      <p className="text-[10px] font-mono uppercase tracking-widest text-muted-foreground">
                        Selected date
                      </p>
                      <h2 className="mt-0.5 text-base font-semibold text-foreground sm:text-lg">
                        {selectedDate ? formatDay(selectedDate) : 'Pick a date'}
                      </h2>
                    </div>
                    {selectedDay && (
                      <div className="flex flex-wrap gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-status-cleared/40 bg-status-cleared/10 px-2.5 py-1 text-[10px] font-mono font-semibold text-status-cleared">
                          <LogIn className="size-3" />
                          {selectedIns} IN
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-info/40 bg-info/10 px-2.5 py-1 text-[10px] font-mono font-semibold text-info">
                          <LogOut className="size-3" />
                          {selectedOuts} OUT
                        </span>
                      </div>
                    )}
                  </div>

                  {selectedDay ? (
                    <ol className="divide-y divide-border">
                      {selectedLogs.map((log) => {
                        const isIn = log.type === 'in'

                        return (
                          <li key={log.id} className="flex items-center gap-3 px-4 py-3.5">
                            <span
                              className={cn(
                                'flex size-9 shrink-0 items-center justify-center rounded-lg border',
                                isIn
                                  ? 'border-status-cleared/30 bg-status-cleared/10 text-status-cleared'
                                  : 'border-info/30 bg-info/10 text-info'
                              )}
                            >
                              {isIn ? <LogIn className="size-4" /> : <LogOut className="size-4" />}
                            </span>
                            <div className="min-w-0 flex-1">
                              <p className="text-sm font-medium text-foreground">
                                {isIn ? 'Checked in' : 'Checked out'}
                              </p>
                              <p className="truncate text-[11px] text-muted-foreground">
                                by {log.performed_by?.name || 'Unknown guard'}
                              </p>
                            </div>
                            <span className="shrink-0 font-mono text-xs font-semibold text-foreground">
                              {formatTime(log.time)}
                            </span>
                          </li>
                        )
                      })}
                    </ol>
                  ) : (
                    <div className="flex flex-col items-center justify-center p-10 text-center">
                      <CalendarDays className="size-7 text-muted-foreground" />
                      <p className="mt-2 text-sm font-medium text-foreground">No scans on this date</p>
                      <p className="mt-1 max-w-xs text-xs text-muted-foreground">
                        Pick a highlighted date on the calendar to view its attendance records.
                      </p>
                    </div>
                  )}
                </section>
              </div>
            )}
          </div>
        )}
      </div>
    </div>
  )
}
