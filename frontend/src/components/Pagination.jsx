import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { textes } from '@/lib/textes'

export function Pagination({ pagination, onPageChange, disabled = false }) {
  if (!pagination) return null

  const total = Number(pagination.last_page ?? 1)
  const current = Number(pagination.current_page ?? 1)
  const start = Math.max(1, current - 2)
  const end = Math.min(total, start + 4)
  const realStart = Math.max(1, end - 4)
  const pages = []
  for (let page = realStart; page <= end; page += 1) pages.push(page)

  return (
    <div className="flex flex-col items-center justify-between gap-3 border-t pt-4 sm:flex-row">
      <p className="text-sm text-muted-foreground">
        Page {current} / {total} — {pagination.total ?? 0} résultat(s)
      </p>
      <div className="flex flex-wrap items-center gap-2">
        <Button variant="outline" size="sm" onClick={() => onPageChange(current - 1)} disabled={disabled || current <= 1}>
          <ChevronLeft className="size-4" />
          {textes.pagination.precedent}
        </Button>
        {pages.map((page) => (
          <Button
            key={page}
            variant={page === current ? 'default' : 'outline'}
            size="sm"
            onClick={() => onPageChange(page)}
            disabled={disabled}
          >
            {page}
          </Button>
        ))}
        <Button variant="outline" size="sm" onClick={() => onPageChange(current + 1)} disabled={disabled || current >= total}>
          {textes.pagination.suivant}
          <ChevronRight className="size-4" />
        </Button>
      </div>
    </div>
  )
}
