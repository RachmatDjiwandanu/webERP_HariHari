# System Design Document
# WebERP Swalayan Hari Hari (PT Karya Ritel Mandiri)

| Atribut | Detail |
| --- | --- |
| **Versi** | 1.1 (Finalized Baseline) |
| **Tanggal** | 21 Desember 2026 |
| **Referensi** | [PRD.md](./PRD.md), [ARCHITECTURE.md](./ARCHITECTURE.md), [proposal_weberp_hari_hari.md](./proposal_weberp_hari_hari.md) |
| **Target Environment** | Backend: Laravel 13 (PHP 8.5) · Frontend: React.js (Vite + TypeScript) · DB: MySQL (`db_hari_hari`) |

---

## 1. High-Level System Architecture

Sistem menggunakan arsitektur **Client–Server SPA + Modular Monolith REST API** dengan satu basis data relasional terpusat (`db_hari_hari`).

```mermaid
flowchart LR
    User["Pengguna (5 Role: Admin, Kasir, Gudang, Pembelian, Manajer)"] --> SPA["React.js SPA (Vite + TypeScript)"]
    SPA -->|"HTTPS / JSON + Bearer Token (/api/v1/*)"| Router["Laravel 13 API Router + Sanctum + RBAC"]

    subgraph Backend ["Modular Monolith (app/Modules)"]
        Auth["Auth Module (users, tokens, RBAC)"]
        Inv["Inventory Module (categories, items, stock_mutations)"]
        SCM["SCM Module (suppliers, orders, order_details)"]
        CRM["CRM Module (customers, promotions)"]
        Sales["Sales & POS Module (sales, sale_details, invoices)"]
        Rep["Reporting Module (Read-Only Queries & Exports)"]

        SCM -->|"InventoryContract"| Inv
        Sales -->|"InventoryContract"| Inv
        Sales -->|"PromotionContract"| CRM
    end

    Router --> Auth
    Router --> Inv
    Router --> SCM
    Router --> CRM
    Router --> Sales
    Router --> Rep

    Backend -->|"Eloquent / DB::transaction()"| MySQL[("MySQL: db_hari_hari (12 Tabel Inti)")]
```

### Prinsip Desain Utama
1. **Single-Door Stock Mutation**: Tidak ada modul selain `Inventory` yang boleh mengubah `items.stok_sekarang` secara langsung. Semua perubahan stok melewati `InventoryContract::recordMutation()` di dalam `DB::transaction()`.
2. **Thin Controllers, Action-Based Business Logic**: Validasi input ditangani `FormRequest`, otorisasi peran ditegakkan di Backend Middleware/Policy, orkestrasi bisnis ditangani `Actions/`, dan `Reporting` murni *read-only* lewat `Queries/`.
3. **Consistent API Envelope**:
   - Sukses: `{ "data": <object|array|null>, "message": "<string>", "meta": <pagination_or_idempotency_meta|null> }`
   - Error: `{ "message": "<string>", "errors": <object|null>, "code": "<string>" }`

---

## 2. Physical Database Design (`db_hari_hari`)

Seluruh **12 tabel inti** menggunakan engine `InnoDB` (`utf8mb4_unicode_ci`) untuk mendukung transaksi ACID, *row-level locking*, dan *foreign key constraints*.

### 2.1 Spesifikasi Tabel, Kolom Tambahan Teknis, & Indexing

| No | Tabel | Primary Key | Foreign Keys | Index & Constraint Penting |
| --- | --- | --- | --- | --- |
| 1 | `users` | `id_user` | — | `UNIQUE(username)`, `UNIQUE(email)`, `INDEX(role, status)` |
| 2 | `categories` | `id_kategori` | — | `UNIQUE(nama_kategori)` |
| 3 | `suppliers` | `id_supplier` | — | `UNIQUE(kode_supplier)`, `INDEX(status)` |
| 4 | `customers` | `id_customer` | — | `UNIQUE(kode_customer)`, `INDEX(tipe_pelanggan, no_telepon)` |
| 5 | `items` | `id_item` | `id_kategori` → `categories`, `id_supplier` → `suppliers` | `UNIQUE(kode_barcode)`, `UNIQUE(kode_sku)`, `INDEX(nama_item)`, `INDEX(stok_sekarang, stok_minimum)` |
| 6 | `orders` | `id_order` | `id_supplier` → `suppliers`, `id_user` → `users` | `UNIQUE(no_order)`, `INDEX(status, tanggal_order)` |
| 7 | `order_details` | `id_order_detail` | `id_order` → `orders` (`CASCADE`), `id_item` → `items` (`RESTRICT`) | `UNIQUE(id_order, id_item)` |
| 8 | `promotions` | `id_promotion` | — | `UNIQUE(kode_promo)`, `INDEX(status, tanggal_mulai, tanggal_selesai)` |
| 9 | `sales` | `id_sale` | `id_customer` → `customers` (`NULLABLE`), `id_user` → `users`, `id_promotion` → `promotions` (`NULLABLE`) | `UNIQUE(no_transaksi)`, `UNIQUE(idempotency_key)`, `INDEX(tanggal_transaksi, status)` |
| 10 | `sale_details` | `id_sale_detail` | `id_sale` → `sales` (`CASCADE`), `id_item` → `items` (`RESTRICT`) | `INDEX(id_sale, id_item)` |
| 11 | `invoices` | `id_invoice` | `id_sale` → `sales` (`CASCADE`) | `UNIQUE(no_invoice)`, `UNIQUE(id_sale)`, `INDEX(status_pembayaran)` |
| 12 | `stock_mutations` | `id_mutasi` | `id_item` → `items` (`RESTRICT`) | `INDEX(id_item, tanggal_mutasi)`, `UNIQUE(no_referensi, id_item, jenis_mutasi)` |

### 2.2 Penyesuaian Kolom Teknis (Tanpa Menambah Tabel Baru)
Untuk memenuhi kebutuhan operasional, integritas transaksi, dan UI Stitch dengan tetap mempertahankan **12 tabel inti**:
1. **`sales.idempotency_key`** (`CHAR(36)` / `VARCHAR(64) NOT NULL`, `UNIQUE`): Mencegah duplikasi transaksi checkout POS saat terjadi *network retry* atau *double-click*.
2. **`sales.uang_diterima`** (`DECIMAL(15,2) NULL`) & **`sales.kembalian`** (`DECIMAL(15,2) NOT NULL DEFAULT 0.00`): Menyimpan nominal pembayaran tunai dan kembalian untuk struk POS.
3. **`sale_details.diskon_item`** (`DECIMAL(15,2) NOT NULL DEFAULT 0.00`): Mendukung fitur *Atur Diskon Produk* per item pada Kasir (POS).
4. **`orders.status`**: Diperluas menjadi `ENUM('pending', 'partial', 'selesai', 'batal')` untuk mendukung penerimaan barang bertahap (*partial receiving*).
5. **`orders.tanggal_estimasi`** (`DATE NULL`) & **`orders.tanggal_terima`** (`DATETIME NULL`): Mendukung pemantauan estimasi tiba dan tanggal penerimaan terakhir pada tab SCM.
6. **`order_details.qty_diterima`** (`INT UNSIGNED NOT NULL DEFAULT 0`): Melacak akumulasi unit yang sudah diterima per item pada suatu PO (`qty_diterima <= qty`).
7. **`items.kode_sku`** (`VARCHAR(30) UNIQUE NOT NULL`) & **`items.stok_sekarang`** (`INT UNSIGNED NOT NULL`): Menjamin stok tidak pernah bernilai negatif pada level schema sekaligus mendukung tampilan SKU & Barcode di Inventaris/POS.
8. **`customers.tier_member`** (`VARCHAR(20) NULL`): Menyimpan atau men-*cache* tier (`Reguler`, `Silver`, `Gold`, `Platinum`) untuk pelanggan `member`. *(Aturan ambang batas poin per tier: **TBD – Business Decision Required**).*

### 2.3 Presisi Perhitungan Keuangan
- **Larangan Floating-Point**: Tipe `float` dan `double` **dilarang** digunakan pada seluruh kalkulasi nominal keuangan (harga, subtotal, diskon, pajak, total belanja, total bayar, uang diterima, kembalian) baik di database maupun di PHP.
- **Representasi Data**:
  - **MySQL**: Gunakan `DECIMAL(15,2)` pada seluruh kolom moneter (`harga_beli`, `harga_jual`, `total_order`, `subtotal`, `diskon_item`, `total_belanja`, `diskon`, `total_bayar`, `uang_diterima`, `kembalian`, `total_tagihan`, `nilai_diskon`, `min_belanja`).
  - **PHP Backend**: Gunakan `string` dengan ekstensi **`BCMath`** (`bcadd`, `bcsub`, `bcmul`, `bcdiv`, `bccomp` dengan skala 2 desimal) atau integer dalam satuan Rupiah terkecil jika tanpa sen.
  - **TypeScript Frontend**: Gunakan integer Rupiah untuk kalkulasi tampilan keranjang sementara; kalkulasi final dan otoritatif **selalu dihitung ulang di Backend**.
- **Aturan Pembulatan & Pajak**:
  - Diskon persentase dibulatkan ke Rupiah terdekat menggunakan metode **`HALF_UP`** (`round(..., 0, PHP_ROUND_HALF_UP)`), atau jika mendukung desimal, skala 2 desimal `HALF_UP`.
  - Penerapan PPN/pajak ritel pada harga jual (inklusif vs eksklusif): **`TBD – Business Decision Required`** (saat ini harga pada `items.harga_jual` diasumsikan harga jual final sesuai PRD/Proposal).

---

## 3. Domain Contracts & Shared Services

### 3.1 `InventoryContract` (`app/Modules/Inventory/Contracts/InventoryContract.php`)
```php
interface InventoryContract
{
    /**
     * Mengubah stok item secara atomik dan mencatat buku besar stock_mutations.
     * Wajib dipanggil di dalam DB::transaction().
     * Menggunakan SELECT ... FOR UPDATE pada baris items.
     *
     * @throws \App\Shared\Exceptions\InsufficientStockException Jika stok_sekarang < qty pada mutasi keluar.
     * @throws \App\Shared\Exceptions\DuplicateMutationException Jika kombinasi (referenceNo, itemId, type) sudah tercatat.
     */
    public function recordMutation(
        int $itemId,
        MutationType $type,
        int $qty,
        string $referenceNo,
        string $description
    ): StockMutation;
}
```

### 3.2 `PromotionContract` (`app/Modules/CRM/Contracts/PromotionContract.php`)
```php
interface PromotionContract
{
    /**
     * Memvalidasi promo (aktif, periode, min_belanja, target_pelanggan)
     * dan mengembalikan nominal diskon sebagai string DECIMAL (BCMath-safe).
     */
    public function calculateDiscount(
        ?int $promotionId,
        ?int $customerId,
        string $subtotal
    ): string;

    /**
     * Menambahkan poin loyalitas untuk pelanggan bertipe 'member'.
     */
    public function addMemberPoints(int $customerId, string $totalBayar): void;
}
```

### 3.3 `DocumentNumberGenerator` (`app/Shared/Support/DocumentNumberGenerator.php`)
Menghasilkan nomor dokumen unik berbasis prefix & urutan bulanan di dalam transaksi database:
- `nextOrderNumber()` → `PO-YYYYMM-XXXX`
- `nextSaleNumber()` → `TRX-YYYYMM-XXXX`
- `nextInvoiceNumber()` → `INV/SHH/YYYYMM/XXXX`
- `nextReceivingRef(string $orderNo, int $batchSeq)` → `RCV-{no_order}-{seq}` (referensi unik untuk setiap sesi penerimaan barang *partial* pada `stock_mutations.no_referensi`).

### 3.4 Shared Enums (`app/Shared/Enums/`)
- `UserRole`: `admin`, `kasir`, `gudang`, `pembelian`, `manajer`
- `MutationType`: `masuk`, `keluar`
- `OrderStatus`: `pending`, `partial`, `selesai`, `batal`
- `SaleStatus`: `lunas`, `pending`, `batal`
- `PaymentMethod`: `tunai`, `qris`, `transfer`, `debit`
- `InvoicePaymentStatus`: `belum_bayar`, `lunas`, `batal`

---

## 4. Core Business Flows & Sequence Diagrams

### 4.1 POS Transaction Idempotency
Untuk mencegah transaksi penjualan ganda akibat *double-click* kasir, gangguan jaringan, atau *client retry*:
1. **Generate Key di Client**: Sebelum mengirim `POST /api/v1/pos/checkout`, frontend membuat UUID v4 `idempotency_key` untuk satu sesi keranjang. Key baru hanya dibuat jika kasir memulai transaksi baru atau mengubah isi keranjang secara eksplisit setelah kegagalan.
2. **Database Unique Constraint**: Tabel `sales` memiliki `UNIQUE KEY uq_sales_idempotency_key (idempotency_key)`.
3. **Alur Penanganan di `CheckoutSaleAction`**:
   - **Langkah 1**: Cek apakah `sales` dengan `idempotency_key` tersebut sudah ada di database.
   - **Jika sudah ada (`status = 'lunas'` atau `'pending'`)**: Backend **tidak** membuat transaksi baru dan **tidak** memotong stok lagi; backend langsung mengembalikan HTTP `200 OK` dengan data `sale` & `invoice` yang sudah tersimpan (ditandai `meta.idempotent_replay = true`).
   - **Jika request pertama mengalami timeout di client tetapi berhasil commit di server**: Saat frontend melakukan retry dengan `idempotency_key` yang sama, server mengembalikan hasil transaksi pertama (`200 OK`) sehingga stok dan tagihan tetap aman.
   - **Jika request pertama gagal dan di-rollback** (misal validasi `422` atau stok kurang `409`): Karena transaksi database di-rollback, `idempotency_key` belum tersimpan di `sales`. Kasir dapat memperbaiki keranjang lalu melakukan retry dengan aman menggunakan `idempotency_key` yang sama (atau key baru jika item berubah).
   - **Race Condition Paralel**: Jika dua request identik tiba bersamaan sebelum commit pertama selesai, `UNIQUE(idempotency_key)` di MySQL akan menolak insert kedua (`SQLSTATE 23000`); handler menangkap error tersebut, membaca record yang sudah berhasil di-commit oleh request pertama, dan mengembalikannya sebagai `200 OK`.

### 4.2 Alur Pembayaran (Tunai vs Non-Tunai)
Sistem **tidak** mengasumsikan semua metode pembayaran langsung lunas:

| Metode Pembayaran | Sifat Alur | `sales.status` Awal | `invoices.status_pembayaran` Awal | Mekanisme Konfirmasi |
| --- | --- | --- | --- | --- |
| **Tunai** (`tunai`) | Sinkron di kasir | `lunas` *(jika `uang_diterima >= total_bayar`)* | `lunas` | Otomatis lunas saat kasir menekan *Proses & Cetak Struk*. |
| **QRIS / Transfer / Debit** | Asinkron / Butuh verifikasi | `pending` *(default)* atau `lunas` *(jika konfirmasi manual kasir)* | `belum_bayar` *(jika `pending`)* / `lunas` | Menunggu konfirmasi pembayaran via endpoint `POST /api/v1/sales/{id}/confirm-payment` oleh kasir/sistem. |

> **Integrasi Payment Gateway**: Integrasi otomatis dengan *payment gateway* eksternal (QRIS dinamis/EDC/Virtual Account) saat ini berstatus **`TBD – Business Decision Required`** (belum diputuskan vendor/mekanismenya). Pada Fase 1, pembayaran non-tunai mendukung pencatatan status `pending` (menunggu bukti/verifikasi) atau konfirmasi manual oleh kasir dengan referensi bukti bayar.

**Aturan Konsistensi Pembayaran, `sales`, `invoices`, dan Stok**:
1. **Pencegahan Pembayaran Ganda**: Endpoint `POST /api/v1/sales/{id}/confirm-payment` menggunakan `SELECT ... FOR UPDATE` pada `sales` dan `invoices`. Jika `sales.status` sudah `lunas` atau `batal`, backend menolak dengan `409 Conflict`.
2. **Pembayaran Pending**: Stok **sudah dikurangi** saat checkout (`sales.status = 'pending'`) agar barang tidak terjual ke pelanggan lain selama menunggu pembayaran; `invoices.status_pembayaran` berstatus `belum_bayar`.
3. **Pembayaran Berhasil**: `sales.status` → `lunas`, `invoices.status_pembayaran` → `lunas`, dan jika pelanggan adalah `member`, `addMemberPoints()` dijalankan tepat satu kali saat transisi ke `lunas`.
4. **Pembayaran Gagal / Dibatalkan**: Melalui `POST /api/v1/sales/{id}/cancel`, `sales.status` → `batal`, `invoices.status_pembayaran` → `batal`, dan stok dikembalikan via `InventoryContract::recordMutation(..., MutationType::MASUK, ..., 'CANCEL-' . $noTransaksi, ...)` dalam satu `DB::transaction()`.

### 4.3 Sequence Diagram: Checkout Kasir (POS) + Idempotency + Payment

```mermaid
sequenceDiagram
    actor Kasir as Kasir
    participant API as PosController
    participant Checkout as CheckoutSaleAction
    participant CRM as PromotionContract
    participant Inv as InventoryContract
    participant DB as MySQL (db_hari_hari)

    Kasir->>API: POST /api/v1/pos/checkout (idempotency_key, items, payment_method)
    API->>Checkout: execute(dto, kasirId)
    Checkout->>DB: SELECT sales WHERE idempotency_key = ?
    alt Transaksi sudah ada (Idempotent Replay)
        DB-->>Checkout: Existing Sale + Invoice
        Checkout-->>API: Return existing result (meta.idempotent_replay = true)
        API-->>Kasir: 200 OK
    else Transaksi baru
        Checkout->>DB: BEGIN TRANSACTION
        Checkout->>CRM: calculateDiscount(promoId, customerId, subtotal)
        CRM-->>Checkout: validPromoDiscount (BCMath string)
        Checkout->>Checkout: Hitung total_bayar & tentukan status ('lunas' jika tunai cukup, 'pending' jika non-tunai belum terkonfirmasi)
        Checkout->>DB: INSERT sales (idempotency_key, status) & sale_details
        loop Setiap item di keranjang
            Checkout->>Inv: recordMutation(itemId, KELUAR, qty, no_transaksi, keterangan)
            Inv->>DB: SELECT items FOR UPDATE
            alt stok_sekarang < qty
                Inv-->>Checkout: Throw InsufficientStockException
                Checkout->>DB: ROLLBACK
                API-->>Kasir: 409 Conflict (Stok tidak mencukupi)
            else stok cukup
                Inv->>DB: UPDATE items SET stok_sekarang = stok_sekarang - qty
                Inv->>DB: INSERT stock_mutations (no_referensi = no_transaksi)
            end
        end
        Checkout->>DB: INSERT invoices (status_pembayaran = 'lunas' atau 'belum_bayar')
        opt status == 'lunas' & customer tipe == 'member'
            Checkout->>CRM: addMemberPoints(customerId, totalBayar)
        end
        Checkout->>DB: COMMIT
        API-->>Kasir: 201 Created (sale + invoice)
    end
```

### 4.4 Partial Receiving pada SCM & Sequence Diagram
Sistem mendukung penerimaan barang PO secara bertahap (*partial receiving*) tanpa menambah tabel baru:
- **Validasi Batas Pesanan**: Pada setiap item di `order_details`, sistem memvalidasi `qty_diterima + qty_terima_baru <= qty`. Jika melebihi `qty`, request ditolak dengan `422 Unprocessable Entity` / `409 Conflict`.
- **Transisi Status PO (`orders.status`)**:
  - `pending`: Belum ada item yang diterima (`SUM(qty_diterima) == 0`).
  - `partial`: Sebagian unit sudah diterima, namun masih ada item dengan `qty_diterima < qty`.
  - `selesai`: Seluruh item pada `order_details` memenuhi `qty_diterima == qty`.
  - `batal`: PO dibatalkan sebelum ada penerimaan barang (`SUM(qty_diterima) == 0`). PO berstatus `partial` atau `selesai` tidak dapat dibatalkan.
- **Pencatatan Mutasi Stok Bertahap**: Setiap sesi penerimaan menghasilkan referensi unik `RCV-{no_order}-{seq}` (misal `RCV-PO-202612-0041-01` untuk 80 unit pertama, `RCV-PO-202612-0041-02` untuk 20 unit sisanya) sehingga tercatat akurat sebagai dua baris kronologis di `stock_mutations` tanpa melanggar unique constraint.

```mermaid
sequenceDiagram
    actor Gudang as Staf Gudang
    participant API as ScmOrderController
    participant ReceiveAct as ReceiveOrderAction
    participant Inv as InventoryContract
    participant DB as MySQL (db_hari_hari)

    Gudang->>API: POST /api/v1/scm/orders/{id}/receive (items: [{id_order_detail, qty_terima}])
    API->>ReceiveAct: execute(orderId, items, userId)
    ReceiveAct->>DB: BEGIN TRANSACTION
    ReceiveAct->>DB: SELECT orders FOR UPDATE (cek status IN ('pending', 'partial'))
    loop Setiap item diterima (qty_terima > 0)
        ReceiveAct->>DB: SELECT order_details FOR UPDATE
        alt qty_diterima + qty_terima > qty
            ReceiveAct->>DB: ROLLBACK
            API-->>Gudang: 422 Unprocessable Entity (Melebihi sisa pesanan)
        else valid
            ReceiveAct->>DB: UPDATE order_details SET qty_diterima = qty_diterima + qty_terima
            ReceiveAct->>Inv: recordMutation(itemId, MASUK, qty_terima, RCV-{no_order}-{seq}, keterangan)
            Inv->>DB: SELECT items FOR UPDATE
            Inv->>DB: UPDATE items SET stok_sekarang = stok_sekarang + qty_terima
            Inv->>DB: INSERT stock_mutations
        end
    end
    ReceiveAct->>DB: Cek apakah semua order_details sudah qty_diterima == qty
    alt Semua terpenuhi
        ReceiveAct->>DB: UPDATE orders SET status = 'selesai', tanggal_terima = NOW()
    else Masih ada sisa
        ReceiveAct->>DB: UPDATE orders SET status = 'partial', tanggal_terima = NOW()
    end
    ReceiveAct->>DB: COMMIT
    API-->>Gudang: 200 OK (Status PO terbaru & sisa pesanan)
```

---

## 5. Inventory Consistency

Mekanisme konsistensi stok dijamin pada 4 lapisan:
1. **Contract-Only Mutation**: `SCM`, `Sales`, dan fitur penyesuaian manual di `Inventory` wajib memanggil `InventoryContract::recordMutation()`.
2. **Atomic Transaction + Row Locking**: `recordMutation()` wajib berjalan di dalam `DB::transaction()` dan mengeksekusi `Item::where('id_item', $itemId)->lockForUpdate()->firstOrFail()` sebelum membaca `stok_awal` dan menghitung `stok_akhir`.
3. **Zero Negative Stock**:
   - Application guard: Jika `MutationType::KELUAR` dan `stok_sekarang < $qty`, lempar `InsufficientStockException` (HTTP `409`).
   - Database guard: Kolom `items.stok_sekarang` bertipe `INT UNSIGNED`.
4. **Deduplikasi Mutasi**: `stock_mutations` memiliki `UNIQUE(no_referensi, id_item, jenis_mutasi)`. Setiap mutasi wajib membawa `no_referensi` transaksi sumber (`TRX-...`, `CANCEL-TRX-...`, `RCV-PO-...`, atau `ADJ-...` untuk penyesuaian manual) sehingga mutasi identik tidak pernah tercatat dua kali.

---

## 6. RBAC Permission Matrix & Backend Enforcement

**Prinsip Otorisasi**: Pembatasan menu di Frontend (`SidebarLayout`) hanya bersifat UX. **Seluruh otorisasi wajib ditegakkan di Backend** melalui Laravel Middleware (`RoleMiddleware`) dan Policy per modul.

| Modul / Resource | Aksi | Admin | Kasir | Gudang | Pembelian | Manajer |
| --- | --- | :---: | :---: | :---: | :---: | :---: |
| **Dashboard** | View | ✅ | — | ✅ | ✅ | ✅ |
| **Inventaris (Kategori & Barang)** | View | ✅ | ✅ *(katalog)* | ✅ | ✅ *(lihat stok)* | ✅ |
| | Create / Update | ✅ | — | ✅ | — | — |
| | Delete | ✅ | — | — | — | — |
| | Export | ✅ | — | ✅ | — | ✅ |
| **Mutasi Stok (Jual Beli & Manual)** | View | ✅ | — | ✅ | — | ✅ |
| | Create (Manual Adjust) | ✅ | — | ✅ | — | — |
| | Export | ✅ | — | ✅ | — | ✅ |
| **SCM (Supplier)** | View | ✅ | — | ✅ | ✅ | ✅ |
| | Create / Update / Delete | ✅ | — | — | ✅ | — |
| **SCM (Purchase Order)** | View | ✅ | — | ✅ | ✅ | ✅ |
| | Create / Update / Cancel | ✅ | — | — | ✅ | — |
| | Approve / Confirm Receive | ✅ | — | ✅ | — | — |
| | Export | ✅ | — | — | ✅ | ✅ |
| **CRM (Pelanggan & Member)** | View | ✅ | ✅ | — | — | ✅ |
| | Create / Update | ✅ | ✅ | — | — | — |
| | Delete | ✅ | — | — | — | — |
| **CRM (Promosi)** | View | ✅ | ✅ | — | — | ✅ |
| | Create / Update / Delete | ✅ | — | — | — | — |
| **Sales & Kasir (POS)** | View (`sales`, `invoices`) | ✅ | ✅ | — | — | ✅ |
| | Create (Checkout POS) | ✅ | ✅ | — | — | — |
| | Confirm Payment / Cancel | ✅ | ✅ | — | — | — |
| | Export / Print Struk | ✅ | ✅ | — | — | ✅ |
| **Reporting (7 Laporan)** | View | ✅ | — | *Stok & Mutasi* | *Pembelian* | ✅ |
| | Export (Excel / PDF) | ✅ | — | *Stok & Mutasi* | *Pembelian* | ✅ |
| **User Management** | View / Create / Update / Delete | ✅ | — | — | — | — |

---

## 7. Security Requirements

1. **Authentication (Laravel Sanctum)**: Token-based API authentication (`personal_access_tokens`). Token memiliki masa berlaku (`expiration` dikonfigurasi di `config/sanctum.php`, mis. 480 menit / 8 jam shift kerja) dan di-revoke saat logout (`currentAccessToken()->delete()`).
2. **Password Hashing**: Seluruh password pada `users.password` di-hash menggunakan `Hash::make()` (Bcrypt cost >= 12 atau Argon2id) dan tidak pernah dikembalikan dalam JSON response.
3. **Rate Limiting**:
   - Endpoint `POST /api/v1/auth/login`: Maksimal **5 percobaan/menit** per kombinasi IP & username (`429 Too Many Requests`).
   - Endpoint sensitif (`/pos/checkout`, `/reports/export`): Rate limit standar API (mis. 60–120 req/menit per user) untuk mencegah abuse.
4. **Input Validation & Sanitasi**: Setiap endpoint wajib menggunakan `FormRequest` dengan aturan tipe data, panjang karakter, enum, dan `exists:` foreign key. Eloquent Parameterized Queries digunakan untuk mencegah SQL Injection; React melakukan auto-escaping output untuk mencegah XSS.
5. **Transport Security (HTTPS) & CORS**:
   - Production wajib menggunakan **HTTPS (TLS 1.2+)**; cookie/header otorisasi tidak dikirim melalui HTTP plain.
   - `config/cors.php` membatasi `allowed_origins` hanya ke domain frontend resmi (bukan wildcard `*` di production).
6. **Audit Log Aktivitas Penting**: Pencatatan log terstruktur (channel `audit` Laravel Log atau tabel log terpisah di fase hardening) untuk: login berhasil/gagal, perubahan stok manual, konfirmasi penerimaan PO, pembatalan PO/transaksi penjualan, perubahan harga barang/promo, dan ekspor laporan.
7. **Perlindungan Data Sensitif**: PII pelanggan (`no_telepon`, `email`, `alamat`) hanya dapat diakses oleh role yang berwenang (`admin`, `kasir`, `manajer`); file `.env`, kredensial database, dan API key dikecualikan dari VCS.

---

## 8. REST API Contract (`/api/v1`)

Seluruh endpoint selain `/auth/login` wajib menyertakan header `Authorization: Bearer <sanctum_token>` dan `Accept: application/json`.

### 8.1 Daftar Endpoint per Modul

| Modul | Method & Endpoint | Deskripsi |
| --- | --- | --- |
| **Auth** | `POST /auth/login`, `POST /auth/logout`, `GET /auth/me` | Autentikasi Sanctum & profil/role aktif |
| **Dashboard** | `GET /dashboard` | KPI summary, grafik tren `7d\|30d\|12m`, alert stok minimum, transaksi terkini |
| **Inventory** | `GET/POST/PUT/DELETE /categories/{id?}`, `GET/POST/PUT/DELETE /items/{id?}` | Master kategori & produk |
| **Inventory** | `GET /stock-mutations`, `POST /stock-mutations/manual` | Buku besar mutasi stok (Jual Beli) & penyesuaian stok manual |
| **SCM** | `GET /scm/summary`, `GET/POST/PUT /scm/suppliers/{id?}` | Ringkasan SCM & master supplier |
| **SCM** | `GET/POST /scm/orders/{id?}`, `POST /scm/orders/{id}/receive`, `POST /scm/orders/{id}/cancel` | Purchase Order & partial/full receiving |
| **CRM** | `GET/POST/PUT /crm/customers/{id?}`, `GET/POST/PUT /crm/promotions/{id?}` | Direktori pelanggan, riwayat, & program promo |
| **Sales/POS** | `GET /pos/catalog`, `POST /pos/checkout` | Katalog/scan barcode & checkout POS idempotent |
| **Sales/POS** | `GET /sales`, `POST /sales/{id}/confirm-payment`, `POST /sales/{id}/cancel`, `GET /invoices/{id}` | Riwayat penjualan, konfirmasi/batal non-tunai, & invoice |
| **Reporting** | `GET /reports/{summary\|sales\|purchases\|inventory\|mutations\|best-sellers\|customers}`, `GET /reports/export` | 7 laporan read-only & ekspor `xlsx\|pdf` |

### 8.2 Contoh Request & Response Standar

#### 1) Request Login (`POST /api/v1/auth/login`)
```json
{
  "username": "kasir01",
  "password": "********"
}
```
#### 2) Response Login Berhasil (`200 OK`)
```json
{
  "data": {
    "token": "1|laravel_sanctum_token_example...",
    "token_type": "Bearer",
    "expires_at": "2026-12-22T03:00:00+07:00",
    "user": {
      "id_user": 3,
      "nama_lengkap": "Sari Wulandari",
      "username": "kasir01",
      "role": "kasir"
    }
  },
  "message": "Login berhasil.",
  "meta": null
}
```

#### 3) Request Checkout POS (`POST /api/v1/pos/checkout`)
```json
{
  "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
  "id_customer": 12,
  "id_promotion": 2,
  "metode_pembayaran": "tunai",
  "uang_diterima": "200000.00",
  "items": [
    {
      "id_item": 101,
      "qty": 2,
      "diskon_item": "2000.00"
    }
  ]
}
```

#### 4) Response Checkout Berhasil (`201 Created`)
```json
{
  "data": {
    "sale": {
      "id_sale": 418,
      "no_transaksi": "TRX-202612-0418",
      "tanggal_transaksi": "2026-12-21T19:45:00+07:00",
      "total_belanja": "169500.00",
      "diskon": "17700.00",
      "total_bayar": "151800.00",
      "metode_pembayaran": "tunai",
      "uang_diterima": "200000.00",
      "kembalian": "48200.00",
      "status": "lunas"
    },
    "invoice": {
      "id_invoice": 418,
      "no_invoice": "INV/SHH/202612/0418",
      "status_pembayaran": "lunas"
    }
  },
  "message": "Transaksi penjualan berhasil diproses.",
  "meta": {
    "idempotent_replay": false
  }
}
```

#### 5) Response Idempotent Retry (`200 OK`)
```json
{
  "data": {
    "sale": {
      "id_sale": 418,
      "no_transaksi": "TRX-202612-0418",
      "status": "lunas",
      "total_bayar": "151800.00"
    },
    "invoice": {
      "id_invoice": 418,
      "no_invoice": "INV/SHH/202612/0418",
      "status_pembayaran": "lunas"
    }
  },
  "message": "Transaksi sudah pernah diproses sebelumnya.",
  "meta": {
    "idempotent_replay": true
  }
}
```

#### 6) Response Stok Tidak Mencukupi (`409 Conflict`)
```json
{
  "message": "Stok tidak mencukupi untuk item: Minyak Goreng Bimoli 2L (tersedia: 1, diminta: 5).",
  "errors": {
    "items": [
      {
        "id_item": 101,
        "available_stock": 1,
        "requested_qty": 5
      }
    ]
  },
  "code": "INSUFFICIENT_STOCK"
}
```

#### 7) Response Validasi Gagal (`422 Unprocessable Entity`)
```json
{
  "message": "Data yang dikirim tidak valid.",
  "errors": {
    "idempotency_key": ["Field idempotency_key wajib diisi."],
    "items.0.qty": ["Jumlah barang minimal 1."]
  },
  "code": "VALIDATION_ERROR"
}
```

#### 8) Response Unauthorized (`401 Unauthorized`)
```json
{
  "message": "Sesi tidak valid atau token telah kedaluwarsa.",
  "errors": null,
  "code": "UNAUTHENTICATED"
}
```

---

## 9. Reporting & KPI Definition

Seluruh query pada modul `Reporting` bersifat *read-only* dan menggunakan filter rentang tanggal (`start_date` s.d. `end_date`).

| KPI / Metrik | Sumber Tabel | Kolom | Rumus Perhitungan | Ketentuan Status & Filter |
| --- | --- | --- | --- | --- |
| **Total Penjualan** | `sales` | `total_bayar`, `tanggal_transaksi`, `status` | `SUM(total_bayar)` | `status = 'lunas'` dalam rentang `tanggal_transaksi` |
| **Total Transaksi Penjualan** | `sales` | `id_sale`, `tanggal_transaksi`, `status` | `COUNT(id_sale)` | `status = 'lunas'` dalam rentang `tanggal_transaksi` |
| **Total Pembelian (Pengadaan)** | `orders` | `total_order`, `tanggal_order`, `status` | `SUM(total_order)` | `status IN ('partial', 'selesai')` *(atau hanya `'selesai'`: **TBD – Business Decision Required**)* |
| **Total PO Aktif / Menunggu Terima** | `orders` | `id_order`, `status` | `COUNT(id_order)` | `status IN ('pending', 'partial')` |
| **Total Stok Tersedia (Unit)** | `items` | `stok_sekarang` | `SUM(stok_sekarang)` | Snapshot terkini seluruh item aktif |
| **Nilai Persediaan (Estimasi)** | `items` | `stok_sekarang`, `harga_beli` | `SUM(stok_sekarang * harga_beli)` | Snapshot terkini seluruh item aktif *(menggunakan `harga_beli`)* |
| **Produk Stok Minimum** | `items` | `id_item`, `stok_sekarang`, `stok_minimum` | `COUNT(id_item)` | `stok_sekarang <= stok_minimum` (`Kritis` jika `<= 50%` min atau `0`, `Menipis` jika `<= stok_minimum` — batas `Kritis`: **TBD – Business Decision Required**) |
| **Stok Awal & Akhir Periode** | `stock_mutations`, `items` | `stok_awal`, `qty`, `jenis_mutasi` | Rekonstruksi kronologis mutasi per periode | Berdasarkan `tanggal_mutasi` dalam periode terpilih |
| **Top Produk Terlaris** | `sale_details`, `sales`, `items` | `qty`, `subtotal` | `SUM(qty)` & `SUM(subtotal)` GROUP BY `id_item` ORDER BY `SUM(qty) DESC` | Join `sales` dengan `sales.status = 'lunas'` dalam rentang tanggal |

---

## 10. Frontend Architecture (`frontend/src/`)

- **`lib/api.ts`**: Instance `Axios` dengan `baseURL: import.meta.env.VITE_API_BASE_URL`, menyisipkan `Authorization: Bearer <token>`, menangani `401` (auto-logout & redirect `/login`), serta menghasilkan `idempotency_key` (`crypto.randomUUID()`) pada modul POS.
- **`routes/ProtectedRoute.tsx`**: Guard rute berdasarkan token & `user.role` (redirect ke halaman default role jika tidak diizinkan).
- **`layouts/SidebarLayout.tsx`**: Sidebar dinamis sesuai role, topbar global search, badge `Stok Menipis` & `Menunggu Terima`, serta profil user.
- **Pemetaan Fitur (`src/features/`)**: `auth/`, `dashboard/`, `jual-beli/`, `inventaris/`, `crm/`, `scm/`, `pos/`, `laporan/` — seluruhnya menggunakan komponen reusable di `src/components/ui/` (`KpiCard`, `StatusBadge`, `DataTable`, `Tabs`, `Modal`, `SidePreviewPanel`) sesuai *Swalayan Hari Hari WebERP - Design System* (`#F8FAFC`, `#FFFFFF`, `#0F172A`, `#1D4ED8`, `tabular-nums`).

---

## 11. Deployment, Backup, & Recovery Strategy

### 11.1 Environment Development vs Production
- **Development**: Laragon (`http://erp-harihari.test/api/v1`) atau `php artisan serve` + Vite dev server (`http://localhost:5173`), `APP_DEBUG=true`.
- **Production**: Nginx/Apache melayani static build React (`frontend/dist/`) dan mengarahkan `/api/*` ke PHP-FPM Laravel (`backend/public/`), HTTPS wajib aktif, `APP_DEBUG=false`, `APP_ENV=production`.

### 11.2 Environment Variables Wajib
- **Backend (`backend/.env`)**: `APP_ENV`, `APP_KEY`, `APP_URL`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=db_hari_hari`, `DB_USERNAME`, `DB_PASSWORD`, `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `QUEUE_CONNECTION=database`, `LOG_CHANNEL=daily`.
- **Frontend (`frontend/.env`)**: `VITE_API_BASE_URL=https://.../api/v1`.

### 11.3 Database Migration Strategy
- Perubahan skema **hanya** melalui Laravel Migrations (`php artisan migrate`).
- Di production: jalankan `php artisan migrate --force` di dalam *maintenance window* (`php artisan down`) setelah backup berhasil dibuat; jangan pernah menjalankan `migrate:fresh` atau `db:wipe` di production.

### 11.4 Database Backup & Restore
- **Backup Harian Otomatis**: Cron job menjalankan `mysqldump --single-transaction --routines --triggers db_hari_hari | gzip > backup_YYYYMMDD.sql.gz` setiap malam (retensi minimal 14–30 hari di lokasi terpisah).
- **Prosedur Restore**: Aktifkan `php artisan down`, ekstrak file backup, jalankan `mysql db_hari_hari < backup_YYYYMMDD.sql`, verifikasi integritas tabel & jumlah baris, lalu `php artisan up`.

### 11.5 Queue Worker, Logging, & Monitoring
- **Queue Worker**: Menggunakan driver `database` (tabel `jobs` sudah tersedia) dengan Supervisor/Windows Service menjalankan `php artisan queue:work --tries=3 --timeout=120` untuk memproses ekspor laporan Excel/PDF berukuran besar secara asinkron jika diperlukan.
- **Logging & Monitoring**: `LOG_CHANNEL=daily` menyimpan log aplikasi & channel `audit` di `storage/logs/`. Monitoring mencakup pengecekan health endpoint (`GET /api/v1/health` atau `/up`), pemakaian disk/RAM database, dan alert jika `failed_jobs` bertambah.

### 11.6 Penanganan Kegagalan Deployment (Rollback)
- Simpan artefak rilis sebelumnya (tag Git / direktori rilis).
- Jika deployment gagal pasca-deploy: kembalikan kode ke rilis sebelumnya, jalankan `php artisan migrate:rollback --step=1` (jika ada migrasi baru yang bermasalah) atau restore database dari snapshot pra-deploy, clear cache (`php artisan optimize:clear`), dan verifikasi endpoint kritis (`/auth/login`, `/pos/checkout`).
