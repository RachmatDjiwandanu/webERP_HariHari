# WebERP — Swalayan Hari Hari

Sistem **WebERP Swalayan Hari Hari** (PT Karya Ritel Mandiri) berbasis **Modular Monolith** dengan pemisahan REST API backend dan antarmuka web frontend dalam satu repositori.

## Tech Stack

- **Backend (`backend/`)**: Laravel 13 (PHP 8.5), Laravel Sanctum (autentikasi token & RBAC)
- **Frontend (`frontend/`)**: React 19 + TypeScript (Vite 8), React Router, Axios
- **Database**: MySQL (`db_hari_hari`)

## Struktur Proyek

```text
ERP_HariHari/
├── ARCHITECTURE.md
├── proposal_weberp_hari_hari.md
├── backend/                  # Laravel 13 REST API
│   └── app/
│       ├── Modules/          # Auth, Inventory, SCM, CRM, Sales, Reporting
│       └── Shared/           # Enums & Support (penomoran PO/TRX/INV)
└── frontend/                 # React.js (Vite)
    └── src/
        ├── features/         # auth, dashboard, jual-beli, inventaris, crm, scm, pos, laporan
        ├── layouts/
        ├── components/ui/
        ├── lib/
        └── routes/
```

## Modul Utama

- **Auth & RBAC**: Autentikasi Sanctum dengan 5 peran (`admin`, `kasir`, `gudang`, `pembelian`, `manajer`).
- **Inventory**: Master kategori, barang, stok minimum, dan buku besar mutasi stok.
- **SCM**: Master supplier, Purchase Order (`PO-YYYYMM-XXXX`), dan penerimaan barang.
- **CRM**: Data pelanggan (umum/member), poin loyalitas, dan promosi/diskon.
- **Sales (POS)**: Transaksi kasir (`TRX-YYYYMM-XXXX`), pembayaran, dan invoice/struk (`INV/SHH/YYYYMM/XXXX`).
- **Reporting**: Dashboard operasional dan 7 laporan read-only.

## Cara Menjalankan (Development)

### 1. Persiapan Database
Pastikan MySQL aktif (misalnya melalui Laragon) dan buat database bernama `db_hari_hari`.

### 2. Backend (`backend/`)
```powershell
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```
API berjalan di `http://127.0.0.1:8000` (health check: `GET /api/v1/health`).

### 3. Frontend (`frontend/`)
```powershell
cd frontend
npm install
npm run dev
```
Aplikasi web berjalan di `http://localhost:5173` dengan proxy `/api` otomatis ke backend port `8000`.
