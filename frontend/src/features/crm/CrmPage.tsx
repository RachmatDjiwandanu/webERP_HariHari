import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function CrmPage() {
  return (
    <ModulePlaceholder
      path="/crm"
      phase="Fase 4 (CRM & Promosi)"
      description="Kelola pelanggan, member, poin loyalitas, dan promo toko."
      features={[
        'Direktori pelanggan & member',
        'Riwayat belanja & poin member',
        'Pengaturan promo & diskon',
        'Target pelanggan promo',
      ]}
    />
  )
}
