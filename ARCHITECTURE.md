# Arsitektur Proyek WebERP — Swalayan Hari Hari

Dokumen ini menjadi panduan arsitektur tim untuk pengembangan **WebERP Swalayan Hari Hari** oleh PT Karya Ritel Mandiri berdasarkan [proposal_weberp_hari_hari.md](./proposal_weberp_hari_hari.md).

---

## 1. Pendekatan Arsitektur

Proyek ini menggunakan **Modular Monolith yang pragmatis** dengan pemisahan folder `backend/` dan `frontend/` dalam satu repository:

- **Backend (`backend/`)**: Laravel 13 (PHP 8.5) sebagai REST API & pengelola logika bisnis.
- **Frontend (`frontend/`)**: React.js (Vite) sebagai antarmuka web berbasis fitur.
- **Database**: MySQL (`db_hari_hari`) dengan 12 tabel inti.
- **Autentikasi**: Laravel Sanctum + RBAC berdasarkan peran pengguna.

Alasan memilih Modular Monolith pragmatis:
- Transaksi lintas modul (pembelian → stok masuk, penjualan → stok keluar → invoice) tetap aman dalam satu `DB::transaction()`.
- Batas antar domain bisnis tegas lewat `app/Modules/` dan `Contracts/`.
- Menghindari *boilerplate* berlebihan (tidak wajib membuat *Domain/Repository/Mapper* terpisah untuk CRUD sederhana).

---

## 2. Struktur Folder Utama

```text
ERP_HariHari/
├── proposal_weberp_hari_hari.md
├── ARCHITECTURE.md
├── backend/                          # Laravel 13 (PHP 8.5)
│   ├── app/
│   │   ├── Modules/
│   │   │   ├── Auth/                 # users + RBAC 5 role
│   │   │   │   ├── Http/
│   │   │   │   │   ├── Controllers/
│   │   │   │   │   ├── Middleware/
│   │   │   │   │   └── Requests/
│   │   │   │   └── Models/User.php
│   │   │   │
│   │   │   ├── Inventory/            # categories, items, stock_mutations
│   │   │   │   ├── Actions/          # RecordStockMutationAction, CheckLowStockAction
│   │   │   │   ├── Contracts/        # InventoryContract
│   │   │   │   ├── Http/
│   │   │   │   │   ├── Controllers/
│   │   │   │   │   └── Requests/
│   │   │   │   └── Models/           # Category, Item, StockMutation
│   │   │   │
│   │   │   ├── SCM/                  # suppliers, orders, order_details
│   │   │   │   ├── Actions/          # CreatePurchaseOrderAction, ReceiveOrderAction
│   │   │   │   ├── Http/
│   │   │   │   │   ├── Controllers/
│   │   │   │   │   └── Requests/
│   │   │   │   └── Models/           # Supplier, Order, OrderDetail
│   │   │   │
│   │   │   ├── CRM/                  # customers, promotions
│   │   │   │   ├── Actions/          # CalculatePromoDiscountAction, AddMemberPointsAction
│   │   │   │   ├── Contracts/        # PromotionContract
│   │   │   │   ├── Http/
│   │   │   │   │   ├── Controllers/
│   │   │   │   │   └── Requests/
│   │   │   │   └── Models/           # Customer, Promotion
│   │   │   │
│   │   │   ├── Sales/                # sales, sale_details, invoices
│   │   │   │   ├── Actions/          # CheckoutSaleAction, GenerateInvoiceAction
│   │   │   │   ├── Http/
│   │   │   │   │   ├── Controllers/  # PosController, SaleController, InvoiceController
│   │   │   │   │   └── Requests/
│   │   │   │   └── Models/           # Sale, SaleDetail, Invoice
│   │   │   │
│   │   │   └── Reporting/            # Read-only lintas tabel
│   │   │       ├── Exports/          # Ekspor Excel / PDF
│   │   │       ├── Http/Controllers/ # DashboardController, ReportController
│   │   │       └── Queries/          # SalesReportQuery, StockMutationQuery, BestSellerQuery, dll.
│   │   │
│   │   └── Shared/
│   │       ├── Enums/                # UserRole, MutationType, PaymentMethod, OrderStatus, SaleStatus
│   │       └── Support/              # Generator nomor dokumen (PO/INV/TRX), helper umum
│   │
│   ├── database/
│   │   ├── migrations/               # 12 tabel inti db_hari_hari
│   │   └── seeders/
│   └── routes/
│       └── api.php
│
└── frontend/                         # React.js (Vite)
    └── src/
        ├── features/
        │   ├── auth/                 # Login
        │   ├── dashboard/            # Dashboard Operasional
        │   ├── jual-beli/            # Modul Jual Beli, Mutasi Stok & Pratinjau Invoice
        │   ├── inventaris/           # Produk, Kategori, Barang Masuk/Keluar
        │   ├── crm/                  # Pelanggan Member & Pengaturan Promosi
        │   ├── scm/                  # Supplier, Purchase Order, Penerimaan Barang
        │   ├── pos/                  # Kasir (POS), Barcode, Keranjang, Pembayaran & Struk
        │   └── laporan/              # 7 Laporan, Filter Periode & Ekspor
        ├── layouts/                  # SidebarLayout (menu dinamis sesuai role)
        ├── components/
        │   └── ui/                   # Komponen reusable (Button, Card, Table, Badge, Modal)
        ├── lib/                      # Axios/API client, formatter Rupiah & tanggal
        └── routes/                   # Konfigurasi routing & proteksi berdasarkan role
```

---

## 3. Pemetaan Modul Backend ke 12 Tabel Inti

| Modul | Tabel | Tanggung Jawab Utama |
| --- | --- | --- |
| `Auth` | `users` | Login, token Sanctum, otorisasi peran (RBAC) |
| `Inventory` | `categories`, `items`, `stock_mutations` | Master barang & kategori, stok minimum, buku besar mutasi stok |
| `SCM` | `suppliers`, `orders`, `order_details` | Master supplier, pembuatan PO, penerimaan barang |
| `CRM` | `customers`, `promotions` | Data pelanggan (umum/member), poin loyalitas, aturan promo/diskon |
| `Sales` | `sales`, `sale_details`, `invoices` | Transaksi kasir (POS), kalkulasi pembayaran, penerbitan invoice/struk |
| `Reporting` | *(tanpa tabel sendiri)* | Agregasi dashboard & 7 laporan operasional (read-only) |

---

## 4. Aturan Komunikasi Antarmodul

1. **Perubahan stok wajib satu pintu (`InventoryContract`)**  
   Modul `SCM` (`ReceiveOrderAction`) dan `Sales` (`CheckoutSaleAction`) **dilarang** mengubah `items.stok_sekarang` secara langsung. Keduanya wajib memanggil `InventoryContract` / `RecordStockMutationAction` di dalam `DB::transaction()` agar `items.stok_sekarang` dan `stock_mutations` selalu sinkron.
2. **Perhitungan promo & poin lewat `CRM`**  
   Modul `Sales` memanggil `PromotionContract` / `CalculatePromoDiscountAction` dari modul `CRM` untuk validasi periode, minimal belanja, dan target pelanggan (umum/member).
3. **`Reporting` bersifat *read-only***  
   Seluruh query analitik dashboard dan 7 laporan ditaruh di `Reporting/Queries/` dan tidak melakukan operasi tulis ke tabel transaksi.
4. **Controller tetap tipis**  
   Validasi ditempatkan di `Http/Requests/`, logika bisnis ditempatkan di `Actions/`, dan Controller hanya mengatur request → action → response JSON.

---

## 5. Matriks Hak Akses (5 Role)

| Fitur Frontend | Admin | Kasir | Staf Gudang | Staf Pembelian | Manajer |
| --- | :---: | :---: | :---: | :---: | :---: |
| `dashboard` | ✅ | - | ✅ | ✅ | ✅ |
| `jual-beli` (Mutasi & Invoice) | ✅ | - | ✅ | - | ✅ |
| `inventaris` | ✅ | - | ✅ | *(lihat stok)* | *(lihat)* |
| `crm` (Pelanggan & Promo) | ✅ | *(pilih/daftar member)* | - | - | *(lihat)* |
| `scm` (Supplier & PO) | ✅ | - | *(penerimaan barang)* | ✅ | *(lihat)* |
| `pos` (Kasir) | ✅ | ✅ | - | - | - |
| `laporan` | ✅ | - | *(stok & mutasi)* | *(pembelian)* | ✅ |

> *Detail izin baca/tulis per endpoint dapat diperhalus saat implementasi middleware & policy.*

---

## 6. Standar & Catatan Penyeragaman Database

Untuk menghindari ketidaksinkronan antara narasi proposal dan diagram ERD:

1. **Enum `users.role`**: Gunakan 5 nilai peran sesuai kebutuhan sistem:
   `admin`, `kasir`, `gudang`, `pembelian`, `manajer`.
2. **Nama tabel detail**: Gunakan bentuk jamak konsisten seperti pada ERD:
   `order_details` dan `sale_details` (bukan `orders_detail` / `sales_detail`).
3. **Format penomoran dokumen** (dikelola di `app/Shared/Support/`):
   - Purchase Order: `PO-YYYYMM-XXXX`
   - Transaksi Penjualan: `TRX-YYYYMM-XXXX`
   - Invoice: `INV/SHH/YYYYMM/XXXX`
4. **Konvensi API**:
   - Prefix endpoint: `/api/v1/...`
   - Response JSON konsisten (`{ data, message, meta }`).
   - Penamaan file PHP mengikuti PascalCase (`CheckoutSaleAction.php`), folder fitur frontend mengikuti kebab-case (`jual-beli/`).
