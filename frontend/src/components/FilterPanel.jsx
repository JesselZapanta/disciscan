import { RotateCcw, Search, SlidersHorizontal, X } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { cn } from '@/lib/utils'

export const filterSelectTriggerClass =
  'h-11 w-full min-w-0 rounded-md border-border bg-secondary/50 px-3 text-xs font-mono text-muted-foreground data-[size=default]:h-11'

export function FilterPanel({
  hasActiveFilters = false,
  onClear,
  children,
  title = 'Search & filters',
  className = '',
  gridClassName = 'mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12',
}) {
  return (
    <div className={cn('mb-6 rounded-lg border border-border bg-card p-3 sm:p-4', className)}>
      <div className="flex items-center justify-between gap-3">
        <div className="flex items-center gap-2 text-[11px] font-mono uppercase tracking-widest text-muted-foreground">
          <SlidersHorizontal className="size-3.5 text-primary" />
          {title}
        </div>
        {hasActiveFilters && onClear && (
          <Button
            type="button"
            variant="ghost"
            onClick={onClear}
            className="h-11 px-2.5 text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground hover:text-foreground sm:h-9"
          >
            <RotateCcw className="size-3.5" />
            Clear
          </Button>
        )}
      </div>
      <div className={gridClassName}>{children}</div>
    </div>
  )
}

export function FilterField({ label, htmlFor, className = '', children }) {
  return (
    <div className={`min-w-0 ${className}`}>
      <label
        htmlFor={htmlFor}
        className="mb-1.5 block text-[10px] font-mono uppercase tracking-widest text-muted-foreground"
      >
        {label}
      </label>
      {children}
    </div>
  )
}

export function SearchField({ id, value, onChange, onClear, placeholder, className = '' }) {
  return (
    <FilterField label="Search" htmlFor={id} className={className}>
      <div className="relative">
        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
        <Input
          id={id}
          type="text"
          value={value}
          onChange={(e) => onChange(e.target.value)}
          placeholder={placeholder}
          className="h-11 w-full rounded-md border-border bg-secondary/50 pl-10 pr-12 text-sm placeholder:text-muted-foreground/60"
        />
        {value && (
          <button
            type="button"
            onClick={onClear}
            aria-label="Clear search"
            className="absolute right-0 top-0 flex h-11 w-11 items-center justify-center rounded-r-md text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/30"
          >
            <X className="size-4" />
          </button>
        )}
      </div>
    </FilterField>
  )
}
