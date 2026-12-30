import type { ReactNode } from 'react'
import { Badge } from '../../components/ui/Badge'
import { MaterialSymbol } from '../../components/ui/icons'
import type { Item } from './types'

interface StockStatusBadgeProps {
  item: Pick<Item, 'stok_sekarang' | 'stok_minimum' | 'stok_menipis'>
}

export function StockStatusBadge({ item }: StockStatusBadgeProps) {
  if (item.stok_sekarang <= 0) {
    return (
      <Badge tone="danger" dot>
        Habis
      </Badge>
    )
  }

  if (item.stok_menipis) {
    return (
      <Badge tone="warning" dot>
        Menipis
      </Badge>
    )
  }

  return (
    <Badge tone="success" dot>
      Aman
    </Badge>
  )
}

interface InventoryEmptyStateProps {
  icon: string
  title: string
  description: string
  action?: ReactNode
}

export function InventoryEmptyState({
  icon,
  title,
  description,
  action,
}: InventoryEmptyStateProps) {
  return (
    <div className="flex flex-col items-center px-5 py-16 text-center">
      <span className="flex size-12 items-center justify-center rounded bg-blue-tint text-accent-blue">
        <MaterialSymbol name={icon} className="text-headline-md" />
      </span>
      <h2 className="mt-4 font-headline text-headline-md text-deep-navy">{title}</h2>
      <p className="mt-1 max-w-md font-body text-body-sm text-slate-muted">{description}</p>
      {action && <div className="mt-4">{action}</div>}
    </div>
  )
}
