import { cn } from '@/lib/utils'

export function Progress({ value = 0, label = 'Progression', className, indicatorClassName, ...props }) {
  const safeValue = Math.max(0, Math.min(100, Number(value) || 0))

  return (
    <div
      role="progressbar"
      aria-label={label}
      aria-valuemin={0}
      aria-valuemax={100}
      aria-valuenow={safeValue}
      className={cn('h-2 w-full overflow-hidden rounded-full bg-muted', className)}
      {...props}
    >
      <div
        className={cn('h-full bg-primary transition-all', indicatorClassName)}
        style={{ width: `${safeValue}%` }}
      />
    </div>
  )
}
