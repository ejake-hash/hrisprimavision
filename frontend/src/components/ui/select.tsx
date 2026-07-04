import type * as React from 'react'
import { cn } from '@/lib/utils'

/**
 * Native <select> styled with design tokens. Full-width by default with a taller
 * mobile tap target (h-11) that tightens to h-9 on >=sm. Pass a width via className
 * (e.g. `sm:w-64`) to constrain it on larger screens.
 */
export function Select({ className, ...props }: React.ComponentProps<'select'>) {
  return (
    <select
      className={cn(
        'border-input text-foreground focus-visible:ring-ring flex h-11 w-full rounded-md border bg-transparent px-3 text-sm outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-50 sm:h-9',
        className,
      )}
      {...props}
    />
  )
}
