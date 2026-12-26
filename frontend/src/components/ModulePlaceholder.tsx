import { Badge } from './ui/Badge'
import { Card } from './ui/Card'
import { IconCheck } from './ui/icons'
import { PageHeader } from './ui/PageHeader'
import { MENU_ITEMS } from '../routes/menu'

interface ModulePlaceholderProps {
  path: string
  phase: string
  description: string
  features: string[]
}

export function ModulePlaceholder({ path, phase, description, features }: ModulePlaceholderProps) {
  const menuItem = MENU_ITEMS.find((item) => item.path === path)
  const title = menuItem?.label ?? 'Halaman'
  const Icon = menuItem?.icon

  return (
    <div className="flex flex-col gap-6">
      <PageHeader title={title} description={description} />

      <Card className="overflow-hidden">
        <div className="grid lg:grid-cols-[minmax(0,1.35fr)_minmax(0,0.65fr)]">
          <div className="p-5 sm:p-6">
            <div className="flex items-start gap-4">
              <span className="flex size-11 shrink-0 items-center justify-center rounded bg-deep-navy text-light-on-secondary">
                {Icon ? (
                  <Icon className="text-headline-md" />
                ) : (
                  <IconCheck className="text-headline-md" />
                )}
              </span>
              <div className="min-w-0">
                <Badge tone="brand">{phase}</Badge>
                <h2 className="mt-2 font-headline text-headline-md text-deep-navy">
                  Halaman ini disiapkan untuk tahap berikutnya.
                </h2>
              </div>
            </div>

            <p className="mt-4 max-w-2xl font-body text-body-md text-slate-muted">
              Fase 1 berfokus pada fondasi aplikasi: autentikasi, hak akses per peran, tata letak,
              dan komponen UI dasar. Fitur {title} akan dibangun pada {phase} di atas fondasi ini.
            </p>

            <div className="mt-6">
              <p className="font-label text-label-sm tracking-[0.14em] text-slate-muted uppercase">
                Rencana fitur
              </p>
              <ul className="mt-3 grid gap-2.5 sm:grid-cols-2">
                {features.map((feature) => (
                  <li
                    key={feature}
                    className="flex items-start gap-2.5 rounded border border-slate-border bg-light-surface-container-low px-3 py-2.5"
                  >
                    <IconCheck filled className="mt-0.5 text-title-sm text-accent-blue" />
                    <span className="font-body text-body-sm text-deep-navy">{feature}</span>
                  </li>
                ))}
              </ul>
            </div>
          </div>

          <aside className="border-t border-slate-border bg-light-surface-container-low p-5 sm:p-6 lg:border-t-0 lg:border-l">
            <p className="font-label text-label-sm tracking-[0.14em] text-slate-muted uppercase">
              Akses peran
            </p>
            <div className="mt-3 flex flex-wrap gap-1.5">
              {menuItem?.roles.map((role) => (
                <Badge key={role} tone="brand">
                  {role}
                </Badge>
              ))}
            </div>
            <p className="mt-4 font-body text-body-sm text-slate-muted">
              Hanya peran di atas yang dapat membuka halaman ini. Peran lain akan melihat halaman
              akses ditolak.
            </p>

            <div className="mt-6 rounded border border-slate-border bg-light-surface p-4">
              <div className="flex items-center gap-2">
                <span
                  aria-hidden="true"
                  className="inline-block size-2 shrink-0 rounded-full bg-accent-blue"
                />
                <span className="font-label text-label-md text-deep-navy">Target rilis</span>
              </div>
              <p className="mt-1.5 font-body text-body-sm text-slate-muted">
                Modul {title} dijadwalkan pada {phase}.
              </p>
            </div>
          </aside>
        </div>
      </Card>
    </div>
  )
}
