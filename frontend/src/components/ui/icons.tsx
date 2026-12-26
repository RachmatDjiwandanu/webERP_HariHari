import type { CSSProperties, HTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

export interface IconProps extends Omit<HTMLAttributes<HTMLSpanElement>, 'children'> {
  filled?: boolean
}

export interface MaterialSymbolProps extends IconProps {
  name: string
}

export function MaterialSymbol({
  name,
  filled = false,
  className,
  style,
  ...props
}: MaterialSymbolProps) {
  return (
    <span
      aria-hidden="true"
      className={cn('material-symbols-outlined shrink-0 select-none', className)}
      style={filled ? ({ fontVariationSettings: "'FILL' 1", ...style } as CSSProperties) : style}
      {...props}
    >
      {name}
    </span>
  )
}

export function IconStorefront(props: IconProps) {
  return <MaterialSymbol name="storefront" {...props} />
}

export function IconDashboard(props: IconProps) {
  return <MaterialSymbol name="dashboard" {...props} />
}

export function IconPos(props: IconProps) {
  return <MaterialSymbol name="point_of_sale" {...props} />
}

export function IconTrade(props: IconProps) {
  return <MaterialSymbol name="swap_horiz" {...props} />
}

export function IconInventory(props: IconProps) {
  return <MaterialSymbol name="inventory_2" {...props} />
}

export function IconCrm(props: IconProps) {
  return <MaterialSymbol name="groups" {...props} />
}

export function IconScm(props: IconProps) {
  return <MaterialSymbol name="local_shipping" {...props} />
}

export function IconReport(props: IconProps) {
  return <MaterialSymbol name="bar_chart" {...props} />
}

export function IconUsers(props: IconProps) {
  return <MaterialSymbol name="manage_accounts" {...props} />
}

export function IconLogout(props: IconProps) {
  return <MaterialSymbol name="logout" {...props} />
}

export function IconSearch(props: IconProps) {
  return <MaterialSymbol name="search" {...props} />
}

export function IconChevronLeft(props: IconProps) {
  return <MaterialSymbol name="chevron_left" {...props} />
}

export function IconChevronRight(props: IconProps) {
  return <MaterialSymbol name="chevron_right" {...props} />
}

export function IconChevronDown(props: IconProps) {
  return <MaterialSymbol name="expand_more" {...props} />
}

export function IconClose(props: IconProps) {
  return <MaterialSymbol name="close" {...props} />
}

export function IconMenu(props: IconProps) {
  return <MaterialSymbol name="menu" {...props} />
}

export function IconEye(props: IconProps) {
  return <MaterialSymbol name="visibility" {...props} />
}

export function IconEyeOff(props: IconProps) {
  return <MaterialSymbol name="visibility_off" {...props} />
}

export function IconCheck(props: IconProps) {
  return <MaterialSymbol name="check_circle" {...props} />
}

export function IconAlert(props: IconProps) {
  return <MaterialSymbol name="warning" {...props} />
}

export function IconInfo(props: IconProps) {
  return <MaterialSymbol name="info" {...props} />
}

export function IconShield(props: IconProps) {
  return <MaterialSymbol name="verified_user" {...props} />
}

export function IconLock(props: IconProps) {
  return <MaterialSymbol name="lock" {...props} />
}

export function IconCalendar(props: IconProps) {
  return <MaterialSymbol name="calendar_today" {...props} />
}

export function IconArrowRight(props: IconProps) {
  return <MaterialSymbol name="arrow_forward" {...props} />
}

export function IconArrowBack(props: IconProps) {
  return <MaterialSymbol name="arrow_back" {...props} />
}

export function IconDownload(props: IconProps) {
  return <MaterialSymbol name="download" {...props} />
}

export function IconPlus(props: IconProps) {
  return <MaterialSymbol name="add" {...props} />
}

export function IconReceipt(props: IconProps) {
  return <MaterialSymbol name="receipt_long" {...props} />
}

export function IconTrendingUp(props: IconProps) {
  return <MaterialSymbol name="trending_up" {...props} />
}

export function IconShoppingCart(props: IconProps) {
  return <MaterialSymbol name="shopping_cart" {...props} />
}

export function IconLoyalty(props: IconProps) {
  return <MaterialSymbol name="loyalty" {...props} />
}

export function IconTask(props: IconProps) {
  return <MaterialSymbol name="fact_check" {...props} />
}

export function IconSwap(props: IconProps) {
  return <MaterialSymbol name="swap_horiz" {...props} />
}
