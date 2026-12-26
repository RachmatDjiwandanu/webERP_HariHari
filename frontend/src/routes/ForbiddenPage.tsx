import { useNavigate } from 'react-router-dom'
import { Button } from '../components/ui/Button'
import { Card } from '../components/ui/Card'
import { IconArrowRight, IconLock } from '../components/ui/icons'
import { useAuth } from '../features/auth/auth-context'
import { getDefaultLandingPath } from './menu'

export function ForbiddenPage() {
  const { user } = useAuth()
  const navigate = useNavigate()
  const homePath = user ? getDefaultLandingPath(user) : '/login'

  return (
    <div className="flex justify-center py-4 sm:py-10">
      <Card className="w-full max-w-xl p-6 sm:p-8">
        <div className="flex items-start gap-4">
          <span className="flex size-12 shrink-0 items-center justify-center rounded bg-error-tint text-light-error">
            <IconLock className="text-headline-md" />
          </span>
          <div className="min-w-0">
            <p className="font-mono text-mono-sm text-accent-blue">ERROR 403</p>
            <h1 className="mt-1.5 font-headline text-headline-lg text-deep-navy">
              Anda tidak memiliki akses ke halaman ini.
            </h1>
          </div>
        </div>

        <p className="mt-4 font-body text-body-md text-slate-muted">
          {user ? (
            <>
              Peran Anda saat ini adalah{' '}
              <span className="font-label text-label-md text-deep-navy">{user.role.nama_role}</span>
              , yang tidak memiliki izin untuk membuka halaman yang diminta.
            </>
          ) : (
            'Akun Anda tidak memiliki izin untuk membuka halaman yang diminta.'
          )}{' '}
          Gunakan menu di samping untuk membuka halaman yang tersedia, atau hubungi administrator
          bila Anda memerlukan akses tambahan.
        </p>

        <div className="mt-6 flex flex-wrap items-center gap-3">
          <Button
            onClick={() => navigate(homePath)}
            rightIcon={<IconArrowRight className="text-title-md" />}
          >
            Kembali ke beranda
          </Button>
        </div>
      </Card>
    </div>
  )
}
