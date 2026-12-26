# Rencana Pengembangan & Implementasi — WebERP Swalayan Hari Hari

> Dokumen kerja turunan dari `proposal_weberp_hari_hari.md` dan `ARCHITECTURE.md`.
> Status repositori: hasil clone `https://github.com/RachmatDjiwandanu/webERP_HariHari.git` pada branch `main`, commit `b4cfa59`.

---

## 1. Status Repositori Saat Ini

### 1.1 Yang sudah ada

| Bagian | Kondisi |
| --- | --- |
| Backend | Skeleton Laravel 13 (PHP 8.5) + Laravel Sanctum 4. Model `User` sudah dipindah ke `app/Modules/Auth/Models/User.php`. |
| Routing API | Baru `GET /api/v1/health` dan `GET /api/v1/user` (auth:sanctum) di `backend/routes/api.php`. |
| Database | Baru migration bawaan Laravel: `users`, `cache`, `jobs`, `personal_access_tokens`. Belum ada 12 tabel inti. |
| Modul backend | Folder `Auth`, `Inventory`, `SCM`, `CRM`, `Sales`, `Reporting`, `Shared` sudah dibuat, isinya masih `.gitkeep` (belum ada kode). |
| Frontend | React 19 + TypeScript 7 + Vite 8 + React Router 7 + Axios. `App.tsx` masih placeholder, `src/lib/api.ts` sudah berisi axios instance + interceptor token. |
| Fitur frontend | Folder `features/*`, `layouts/`, `components/ui/`, `routes/` masih kosong. |
| Branch remote | `main` plus `feat/auth`, `feat/inventory`, `feat/scm`, `feat/crm`, `feat/sales`, `feat/reporting`. **Semua branch masih menunjuk commit yang sama dengan `main`** (belum ada pekerjaan). |
| Dokumentasi | `README.md`, `ARCHITECTURE.md`, `proposal_weberp_hari_hari.md`. |

### 1.2 Kesiapan lingkungan mesin pengembangan (hasil pemeriksaan)

| Kebutuhan | Status | Catatan |
| --- | --- | --- |
| Git | ✅ 2.53 | Clone berhasil. |
| PHP | ✅ 8.5.0 | Sesuai kebutuhan Laravel 13. |
| Composer | ✅ 2.8.12 | — |
| Node / npm | ✅ 24.16 / 11.13 | — |
| MySQL | ✅ MariaDB 11.8.10 portable | Dipasang di `E:\Tools\mariadb` (kompatibel protokol MySQL, tanpa admin), port `3306`, database `db_hari_hari`, auto-start saat login. Kendali: `scripts/db-start.ps1` / `scripts/db-stop.ps1` atau task VS Code. |
| Skema database | ✅ diimpor dari dump | `backend/database/db_hari_hari.sql` → 13 tabel (12 tabel inti + `roles` berisi 5 peran), database `db_hari_hari`. Impor ulang: `scripts/db-import.ps1` atau task `Database: Import SQL`. |
| `backend/vendor`, `backend/.env` | ✅ siap | `composer install` selesai, `.env` dibuat, `APP_KEY` terisi. Driver session/cache/queue lokal memakai `file`/`sync` karena dump tidak menyertakan tabel infrastruktur Laravel. |
| `frontend/node_modules` | ✅ siap | `npm install` selesai, termasuk Prettier (`npm run format`). |
| VS Code | ✅ siap | 15 ekstensi proyek terpasang; `.vscode/settings.json`, `extensions.json`, `tasks.json`, `.editorconfig`, `api.http` tersedia. |

---

## 2. Ketidaksesuaian Dokumen yang Perlu Diselesaikan Lebih Dulu

Proposal dan ERD punya beberapa perbedaan kecil. `ARCHITECTURE.md` sudah menetapkan sebagian; sisanya perlu dikunci sebelum migration dibuat.

| No | Topik | Di proposal / ERD | Rekomendasi |
| --- | --- | --- | --- |
| 1 | Nama tabel detail | Proposal: `orders_details`, `sales_details`; ERD: `order_details`, `sale_details` | Ikuti ERD & `ARCHITECTURE.md`: `order_details`, `sale_details`. |
| 2 | Role user | ERD: `admin, kasir, gudang`; narasi: 5 role | Ikuti `ARCHITECTURE.md`: `admin, kasir, gudang, pembelian, manajer`. |
| 3 | Kolom `users` | ERD: `nama_lengkap`, `username`, `role`, `status`; skeleton Laravel: `name` | Ubah migration awal `users` agar sesuai ERD + kolom Laravel (`email`, `password`, `remember_token`). Belum ada data produksi, aman diubah. |
| 4 | Diskon per produk | Proposal §2.5.1 & mockup POS menyebut diskon per barang; ERD `sale_details` tidak punya kolom diskon | Tambah kolom `diskon` (decimal, default 0) di `sale_details`. Tidak menambah tabel. |
| 5 | Uang diterima & kembalian | Mockup POS butuh input uang diterima & kembalian; ERD `sales` tidak punya kolomnya | Tambah kolom nullable `uang_diterima` dan `kembalian` di `sales` agar struk bisa dicetak ulang akurat. |
| 6 | Timestamp `stock_mutations` | ERD hanya punya `tanggal_mutasi` | Model `StockMutation` pakai `$timestamps = false`. |
| 7 | Nama tabel invoice | Teks proposal kadang `invoice`; ERD `invoices` | Gunakan `invoices`. |
| 8 | Login | Form login proposal: email **atau** username | Endpoint login menerima `login` (email/username) + `password`. |

> Tabel infrastruktur Laravel/Sanctum (`personal_access_tokens`, `cache`, `jobs`, `sessions`, `password_reset_tokens`) tetap dipakai; yang dimaksud "12 tabel inti" adalah tabel domain.
>
> **Update — dump resmi `backend/database/db_hari_hari.sql` (22 Des 2026) menjadi acuan skema terbaru:**
> - Menambah tabel `roles` (5 peran: Admin, Kasir, Staff Gudang, Staff Pembelian, Manajer) dan `users.id_role` sebagai FK ke `roles`.
> - `users`: PK `id_user`, kolom `nama_lengkap`, `username` (unik), `email` (unik), `password`, `status` varchar(20) default `aktif`; tidak ada `remember_token`/`email_verified_at`.
> - `items.id_supplier` wajib (`NOT NULL`), `invoices.id_sale` unik (1 penjualan = 1 invoice), `sale_details` tanpa `diskon`, `sales` tanpa `uang_diterima`/`kembalian`.
> - Dump tidak menyertakan tabel infrastruktur Laravel (`migrations`, `cache`, `jobs`, `sessions`, `personal_access_tokens`); tabel `personal_access_tokens` untuk Sanctum perlu ditambahkan lewat migration di Fase 1.
> - Migration bawaan `users` harus disesuaikan dengan skema dump sebelum `php artisan migrate` dijalankan (database lokal saat ini sudah berisi tabel hasil impor dump, sehingga migration bawaan akan bentrok di tabel `users`).

---

## 3. Keputusan Desain yang Perlu Dikunci

Usulan default di bawah ini yang akan dipakai jika tidak ada perubahan dari pemilik proyek.

| Kode | Topik | Usulan default |
| --- | --- | --- |
| D1 | Gaya penamaan DB | Nama tabel & kolom persis ERD (`id_kategori`, `id_item`, `id_order`, dst.). Eloquent mendefinisikan `$table`, `$primaryKey`, `$timestamps` secara eksplisit. |
| D2 | Stok awal | Saat item dibuat dengan `stok_awal > 0`, sistem otomatis mencatat mutasi `masuk` dengan referensi `STOK-AWAL` dan `stok_sekarang = stok_awal`. |
| D3 | Poin member | 1 poin per Rp10.000 dari `total_bayar` (dibulatkan ke bawah), hanya untuk transaksi pelanggan `member` yang `lunas`. **Perlu konfirmasi aturan bisnis.** |
| D4 | Promosi | Maksimal 1 promo per transaksi (`sales.id_promotion`). Promo dipilih eksplisit oleh kasir (`id_promotion`), divalidasi di server (status aktif, periode, `min_belanja`, `target_pelanggan`). Diskon dihitung setelah diskon per item; hasil akhir tidak boleh membuat `total_bayar < 0`. |
| D5 | Diskon per item | Nominal rupiah per baris di `sale_details.diskon`, dibatasi `0 ≤ diskon ≤ qty × harga_jual`. |
| D6 | Pembayaran | `tunai` wajib `uang_diterima ≥ total_bayar` (`kembalian = uang_diterima − total_bayar`); `qris`, `transfer`, `debit` dianggap bayar pas dan langsung `lunas`. |
| D7 | Status transaksi | POS selalu membuat transaksi `lunas` + invoice `lunas`. Status `pending`/`batal` dan void/retur **di luar MVP** (fase lanjutan; void wajib mengembalikan stok lewat mutasi `masuk`). |
| D8 | Penerimaan PO | MVP hanya penerimaan penuh (`pending → selesai`). PO `batal` hanya dari status `pending`. PO `selesai` tidak bisa diterima dua kali. Partial receive masuk fase lanjutan. |
| D9 | Nomor dokumen | `PO-YYYYMM-XXXX`, `TRX-YYYYMM-XXXX`, `INV/SHH/YYYYMM/XXXX`. Generator di `app/Shared/Support/`, dipanggil di dalam `DB::transaction()` dengan row lock + unique index, retry bila bentrok. |
| D10 | Format respons API | Sukses: `{ data, message, meta }` (`meta` untuk pagination/filter). Error validasi: HTTP 422 `{ message, errors }`. Error lain: HTTP 4xx/5xx dengan `message`. |
| D11 | Otorisasi | Middleware role (`role:admin,kasir,...`) di route + pengecekan kepemilikan data bila perlu. Matriks akses mengikuti `ARCHITECTURE.md` §5. |
| D12 | Styling frontend | Tailwind CSS v4 + komponen UI internal (`Button`, `Card`, `Table`, `Badge`, `Modal`, `Input`, `Pagination`, `Toast`) di `src/components/ui/`. Tanpa UI library berat. |
| D13 | Ekspor laporan | Excel (`maatwebsite/excel`) dan PDF (`barryvdh/laravel-dompdf`) dikerjakan di akhir Fase 6 / Fase 7 (opsional, sesuai proposal "apabila diterapkan"). |
| D14 | Pengujian | Backend: PHPUnit feature/unit test per modul (wajib untuk aksi transaksi). Frontend: `tsc --noEmit` + `oxlint`; pengujian alur manual sesuai 9 skenario proposal. |

> **Catatan dump (22 Des 2026):** pada dump resmi, `sale_details` belum memiliki kolom `diskon` dan `sales` belum memiliki `uang_diterima`/`kembalian` (berdampak pada D4–D6). Sebelum Fase 5, putuskan apakah tetap mengikuti dump (diskon hanya di level transaksi; kembalian dihitung di frontend dan tidak disimpan) atau menambah kolom lewat migration. Baseline skema mengikuti dump `backend/database/db_hari_hari.sql`.

---

## 4. Prasyarat & Persiapan Awal (Fase 0)

### 4.1 Sudah disiapkan di mesin pengembangan

- **Database**: MariaDB 11.8.10 portable di `E:\Tools\mariadb` (port `3306`, database `db_hari_hari`), tanpa hak admin. Start/stop lewat `scripts/db-start.ps1` / `scripts/db-stop.ps1` atau task VS Code. Auto-start saat login via shortcut `start-harihari-db.vbs` di folder Startup Windows.
- **Backend**: `composer install`, `.env` (dari `.env.example`), `php artisan key:generate`, migration bawaan sukses ke `db_hari_hari`. `php artisan test` lulus (2 test).
- **Frontend**: `npm install` + Prettier (`npm run format`, `npm run format:check`). `npm run typecheck`, `npm run lint`, `npm run build` lulus.
- **VS Code**: ekstensi terpasang — Laravel, Laravel Blade, Laravel Pint, DotENV, Tailwind CSS IntelliSense, Oxc (oxlint), Prettier, GitLens, Git Graph, Error Lens, REST Client, SQLTools + MySQL driver, EditorConfig, GitHub Pull Requests, PHP Debug. Konfigurasi workspace di `.vscode/` (`settings.json`, `extensions.json`, `tasks.json`), `.editorconfig`, `.prettierrc.json` (frontend), dan `api.http` untuk uji API.
- **Catatan PHP**: tiga PHP language server terpasang (Intelephense, DevSense PHP Tools, Zobo) — sebaiknya sisakan satu agar diagnosa tidak ganda. Xdebug belum terpasang di PHP Herd Lite, jadi step debugging belum aktif.

### 4.2 Cara menjalankan harian

1. Buka folder proyek di VS Code, lalu **Terminal → Run Task → `Dev: Database + Backend + Frontend`** (atau jalankan `php artisan serve` di `backend/` dan `npm run dev` di `frontend/` di dua terminal).
2. Verifikasi: `GET http://127.0.0.1:8000/api/v1/health` → `status: ok` (bisa lewat `api.http` + ekstensi REST Client), dan halaman `http://localhost:5173` tampil.
3. Task lain yang tersedia: `Backend: Test`, `Backend: Migrate + Seed`, `Frontend: Typecheck`, `Frontend: Lint`, `Database: Start`, `Database: Stop`.
4. Opsional (sesuai `backend/AGENTS.md`): `composer require laravel/boost --dev && php artisan boost:install`.
5. Sepakati keputusan di §3 dan perbarui `ARCHITECTURE.md` bila ada perubahan.

**Selesai jika:** migrate sukses ke `db_hari_hari`, backend & frontend jalan, dan keputusan §3 disetujui.

---

## 5. Roadmap Tahapan Pengembangan

Pendekatan: **full-stack per modul dalam satu branch** (`feat/<modul>`), sehingga setiap fase menghasilkan fitur yang bisa didemokan end-to-end. Urutan merge mengikuti ketergantungan: `auth → inventory → scm → crm → sales → reporting`.

| Fase | Fokus | Estimasi | Branch | Prasyarat |
| --- | --- | --- | --- | --- |
| 0 | Persiapan lingkungan & kesepakatan desain | 1–2 hari | `main` | — |
| 1 | Fondasi: 12 tabel, Auth, RBAC, layout & UI kit | 2–3 hari | `feat/auth` | Fase 0 |
| 2 | Inventory (kategori, item, mutasi stok) | 2–3 hari | `feat/inventory` | Fase 1 |
| 3 | SCM (supplier, PO, penerimaan barang) | 2–3 hari | `feat/scm` | Fase 2 |
| 4 | CRM & Promosi (pelanggan, poin, promo) | 2–3 hari | `feat/crm` | Fase 1 |
| 5 | Sales / POS, Invoice & Jual Beli | 3–4 hari | `feat/sales` | Fase 2 & 4 |
| 6 | Reporting & Dashboard | 2–3 hari | `feat/reporting` | Fase 2–5 |
| 7 | Pengujian menyeluruh, UAT, deploy, dokumentasi | 2–3 hari | `main` | Semua fase |

---

### Fase 1 — Fondasi: Database, Auth, RBAC, Layout & UI Kit

**Backend**
- Migration tabel domain sesuai dump `backend/database/db_hari_hari.sql`: `roles`, `users` (revisi dari default migration), `categories`, `suppliers`, `customers`, `items`, `orders`, `order_details`, `sales`, `sale_details`, `invoices`, `stock_mutations`, `promotions`, ditambah tabel `personal_access_tokens` untuk Sanctum. `php artisan migrate:fresh --seed` harus menghasilkan skema yang sama dengan dump.
- Model Eloquent di tiap `Modules/*/Models` + relasi + cast enum.
- Enum di `app/Shared/Enums/`: `UserRole`, `ActiveStatus`, `CustomerType`, `DiscountType`, `PromotionTarget`, `MutationType`, `PaymentMethod`, `OrderStatus`, `SaleStatus`, `InvoiceStatus`.
- `app/Shared/Support/DocumentNumberGenerator` (PO/TRX/INV).
- Auth: `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`; middleware `role`; CRUD user oleh admin (opsional di fase ini, minimal list + nonaktifkan akun).
- Seeder: 5 akun demo (satu per role), kategori contoh.
- Exception handler: format error konsisten untuk request `api/*`.

**Frontend**
- Setup Tailwind CSS v4, struktur `routes/`, `layouts/SidebarLayout` (menu dinamis per role), `features/auth` (halaman login).
- Auth context/store (token + user di `localStorage`), protected route + role guard, redirect 401 ke login, halaman 403/404.
- `lib/formatters.ts` (Rupiah, tanggal Indonesia), komponen UI dasar.

**Selesai jika:** semua tabel ter-migrate + ter-seed; kelima role bisa login dan hanya melihat menu sesuai matriks; endpoint tanpa token → 401, role salah → 403; test auth lulus.

---

### Fase 2 — Inventory

**Backend**
- CRUD `categories` (`GET/POST/PUT/DELETE /categories`).
- CRUD `items` (`GET/POST/PUT/DELETE /items`, detail, pencarian/filter kategori/stok menipis, pencarian barcode untuk POS).
- `InventoryContract` + `RecordStockMutationAction` (wajib satu pintu): lock baris item, validasi stok cukup, tulis `stock_mutations` (`stok_awal`, `qty`, `stok_akhir`, `no_referensi`, `jenis_mutasi`), update `items.stok_sekarang`, rollback seluruh transaksi bila gagal.
- `CheckLowStockAction`: item dengan `stok_sekarang ≤ stok_minimum`.
- Endpoint `GET /stock-mutations` (filter tanggal, jenis, item, referensi) + ringkasan untuk halaman Jual Beli.

**Frontend**
- Halaman `features/inventaris`: tab Data Produk, Kategori Produk, Barang Masuk, Barang Keluar, Laporan Persediaan; kartu ringkasan; form tambah/edit item & kategori; badge stok menipis; modal konfirmasi hapus.

**Selesai jika:** tambah item dengan stok awal menghasilkan mutasi `masuk`; stok tidak pernah negatif; mutasi gagal → stok & catatan tidak berubah; halaman inventaris berfungsi untuk role yang berhak.

---

### Fase 3 — SCM

**Backend**
- CRUD `suppliers`.
- `CreatePurchaseOrderAction`: validasi supplier aktif + item, generate `no_order`, simpan `orders` + `order_details`, hitung `total_order`, status `pending`.
- Update/batal PO hanya saat `pending`.
- `ReceiveOrderAction`: hanya PO `pending`; dalam satu `DB::transaction()` panggil `InventoryContract` untuk setiap detail, ubah status `selesai`; tolak penerimaan kedua (idempotent).
- Endpoint saran pembelian: daftar item stok menipis.

**Frontend**
- Halaman `features/scm`: tab Ringkasan SCM, Data Supplier, Pengadaan Barang (buat PO), Status Pesanan, Penerimaan Barang, Riwayat Pengadaan; kartu ringkasan & status PO.

**Selesai jika:** PO tersimpan dengan nomor benar; penerimaan menambah stok + mutasi masuk; PO selesai tidak bisa diterima ulang; pembatalan PO tidak mengubah stok.

---

### Fase 4 — CRM & Promosi

**Backend**
- CRUD `customers` (kode customer otomatis, tipe `umum/member`, poin, tanggal daftar), riwayat belanja pelanggan.
- CRUD `promotions` (validasi periode, tipe diskon, nilai, `min_belanja`, target, status).
- `CalculatePromoDiscountAction` + `PromotionContract`: validasi kelayakan promo dan hitung diskon.
- `AddMemberPointsAction`: tambah poin member setelah transaksi (dipanggil dari Sales).

**Frontend**
- Halaman `features/crm`: direktori pelanggan & member, form tambah/edit, panel detail + riwayat transaksi + poin, tab pengaturan promosi.

**Selesai jika:** promo di luar periode/nonaktif/minimal belanja tidak terpenuhi ditolak; member mendapat poin sesuai aturan D3; riwayat pelanggan menampilkan transaksi terkait.

---

### Fase 5 — Sales / POS, Invoice & Jual Beli *(paling kritis)*

**Backend**
- `POST /sales/preview`: hitung subtotal, diskon item, diskon promo, total bayar, kembalian, perkiraan poin — tanpa menyimpan.
- `CheckoutSaleAction` (satu `DB::transaction()`):
  1. Lock & validasi item + stok.
  2. Hitung subtotal per baris & diskon per item (D5).
  3. Hitung promo via `PromotionContract` (D4).
  4. Generate `no_transaksi`, simpan `sales` + `sale_details`.
  5. Panggil `InventoryContract` untuk setiap item (mutasi `keluar` + kurangi stok).
  6. Generate `no_invoice`, simpan `invoices` (status `lunas`).
  7. Tambah poin via `AddMemberPointsAction` bila member.
- Daftar/detail penjualan & invoice (`GET /sales`, `GET /sales/{id}`, `GET /invoices`, `GET /invoices/{id}`).
- Katalog produk POS (`GET /pos/items` atau reuse `GET /items` dengan filter tersedia).

**Frontend**
- Halaman `features/pos`: panel katalog + pencarian/pindai barcode, keranjang (qty, diskon item), pilih pelanggan member, pilih promo, metode pembayaran, uang diterima & kembalian, tombol Proses & Cetak Struk, tampilan struk siap cetak (`window.print`).
- Halaman `features/jual-beli`: kartu Stok Awal / Total Transaksi / Stok Akhir, filter tanggal & jenis mutasi, tabel mutasi stok, panel pratinjau invoice + cetak invoice.

**Selesai jika:** checkout mengurangi stok + mencatat mutasi + menerbitkan invoice dengan nomor benar; stok kurang → 422 tanpa data tersimpan; dua transaksi bersamaan pada stok terakhir tidak menghasilkan stok negatif (uji di MySQL); diskon item + promo + poin terhitung benar.

---

### Fase 6 — Reporting & Dashboard

**Backend** (`app/Modules/Reporting/Queries/`, read-only)
- Dashboard: total penjualan, total pembelian, jumlah produk, stok minimum, tren penjualan/pembelian (7 hari / 30 hari / 12 bulan), peringatan stok minimum, aktivitas transaksi terkini.
- 7 laporan sesuai proposal §2.6.1: penjualan, pembelian, persediaan, mutasi stok, produk terlaris, pelanggan, promosi — dengan filter rentang tanggal, pencarian, pengurutan, pagination.
- Ekspor Excel/PDF (D13).

**Frontend**
- Halaman `features/dashboard`: kartu ringkasan, grafik batang tren, panel stok minimum, tabel aktivitas terkini.
- Halaman `features/laporan`: filter periode, tab 7 laporan, kartu ringkasan, grafik perbandingan penjualan vs pembelian, tombol ekspor.

**Selesai jika:** angka laporan konsisten dengan data transaksi (diuji dengan data seed); filter periode bekerja; role hanya bisa mengakses laporan yang diizinkan.

---

### Fase 7 — Pengujian Menyeluruh, UAT, Deploy & Dokumentasi

- Jalankan seluruh feature test + uji manual 9 skenario proposal (§8) dengan akun tiap role.
- Perbaikan bug, validasi, pesan error, konsistensi format Rupiah/tanggal, cek responsif halaman utama (POS minimal nyaman di layar kasir).
- Build produksi frontend (`npm run build`), konfigurasi deployment (VPS/shared hosting: backend Laravel + MySQL + hasil build React; set `APP_ENV=production`, `APP_DEBUG=false`, domain & CORS/Sanctum).
- Backup database & dokumentasi: update `README.md`, daftar endpoint, panduan singkat per role, ringkasan hasil pengujian untuk laporan akhir.

**Selesai jika:** semua skenario uji lulus, aplikasi bisa diakses dari URL deploy, akun demo siap, dokumentasi diperbarui.

---

## 6. Jadwal & Strategi Branch

### 6.1 Perkiraan jadwal (tim kecil 3–5 orang)

| Minggu | Fokus | Catatan paralel |
| --- | --- | --- |
| 1 | Fase 0 + Fase 1 | Semua terlibat kesepakatan desain & migrasi. |
| 2 | Fase 2 (Inventory) | — |
| 3 | Fase 3 (SCM) | Fase 4 (CRM) bisa mulai paralel setelah Fase 1 karena hanya bergantung pada Auth. |
| 4 | Fase 4 (CRM) | Rapikan frontend SCM/CRM. |
| 5 | Fase 5 (Sales/POS) | Sisakan buffer 1 hari; fase ini paling berisiko. |
| 6 | Fase 6 (Reporting) | Frontend laporan bisa paralel dengan query backend setelah kontrak API disepakati. |
| 7 | Fase 7 (UAT, deploy, dokumen) | Buffer perbaikan bug. |

Total estimasi: ± 19–27 hari kerja pengembangan + 2–3 hari pengujian/deploy; sekitar **6–7 minggu** jika dikerjakan bertahap, bisa lebih cepat dengan paralelisasi.

### 6.2 Aturan Git

- `main` selalu stabil dan bisa dijalankan.
- Satu branch per fase: `feat/auth`, `feat/inventory`, `feat/scm`, `feat/crm`, `feat/sales`, `feat/reporting` (branch sudah tersedia di remote).
- Sebelum mulai di branch baru, sinkronkan dulu dengan `main` (`git merge main` / rebase) karena branch saat ini masih di commit awal.
- Merge ke `main` lewat Pull Request + minimal 1 review; urutan merge: `auth → inventory → crm → scm → sales → reporting` (SCM dan CRM boleh ditukar; keduanya hanya butuh Inventory/Auth).
- Commit kecil dengan pesan jelas, misalnya `feat(inventory): tambah endpoint mutasi stok` atau `fix(sales): cegah stok negatif saat checkout`.

---

## 7. Kontrak API Awal (prefix `/api/v1`)

| Modul | Endpoint utama | Akses (lihat matriks §5 ARCHITECTURE) |
| --- | --- | --- |
| Auth | `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`; `GET/POST/PUT/DELETE /users` | publik (login), semua role login, admin (users) |
| Inventory | `GET/POST/PUT/DELETE /categories`; `GET/POST/PUT/DELETE /items`; `GET /items/low-stock`; `GET /stock-mutations`; `GET /stock-mutations/summary` | admin, gudang, pembelian/manajer (baca) |
| SCM | `GET/POST/PUT/DELETE /suppliers`; `GET/POST /orders`; `GET/PUT /orders/{id}`; `POST /orders/{id}/cancel`; `POST /orders/{id}/receive` | admin, pembelian; gudang (penerimaan); manajer (baca) |
| CRM | `GET/POST/PUT/DELETE /customers`; `GET /customers/{id}/sales`; `GET/POST/PUT/DELETE /promotions` | admin; kasir (cari/daftar pelanggan); manajer (baca) |
| Sales | `POST /sales/preview`; `POST /sales/checkout`; `GET /sales`; `GET /sales/{id}`; `GET /invoices`; `GET /invoices/{id}` | admin, kasir |
| Reporting | `GET /dashboard/summary`; `GET /reports/{sales,purchases,inventory,stock-mutations,best-sellers,customers,promotions}`; `GET /reports/{jenis}/export` | admin, manajer; gudang (stok & mutasi); pembelian (pembelian) |

Detail payload & contoh respons akan ditulis di `ARCHITECTURE.md` atau `docs/api.md` saat tiap fase dimulai.

---

## 8. Rencana Pengujian

### 8.1 Sembilan skenario wajib dari proposal §3.2

| No | Skenario | Ekspektasi |
| --- | --- | --- |
| 1 | Admin menambah kategori & barang | Data tersimpan dan tampil di daftar. |
| 2 | Staf pembelian membuat PO | `orders` dan `order_details` tersimpan benar. |
| 3 | Staf gudang konfirmasi penerimaan | Stok bertambah, mutasi `masuk` tercatat. |
| 4 | Kasir menyelesaikan penjualan | `sales`, `sale_details` tersimpan, stok berkurang, invoice terbit. |
| 5 | Kasir memberi diskon pada item | Diskon & total dihitung sesuai ketentuan. |
| 6 | Kasir menghubungkan transaksi ke member | Transaksi muncul di riwayat pelanggan + poin bertambah. |
| 7 | Admin mengatur promosi | Promosi tersimpan dan terpakai sesuai periode & ketentuan. |
| 8 | Manajer membuka laporan per periode | Data laporan sesuai transaksi & periode. |
| 9 | Peran berbeda membuka menu | Menu & aksi mengikuti peran (FE & API 403). |

### 8.2 Pengujian tambahan (wajib)

- Auth: login email/username, password salah → 422, logout mencabut token, akses tanpa token → 401, role salah → 403.
- Inventaris: mutasi dengan stok tidak cukup → gagal & rollback; mutasi `masuk`/`keluar` mengubah `stok_sekarang` secara konsisten; `stok_awal` tercatat saat item dibuat.
- SCM: PO `selesai` tidak bisa diterima dua kali; PO `batal` tidak menambah stok; total PO = jumlah subtotal detail.
- POS: checkout dengan keranjang kosong ditolak; `uang_diterima < total_bayar` (tunai) ditolak; promo nonaktif/kadaluarsa/target tidak sesuai ditolak; dua checkout bersamaan pada stok terakhir → satu sukses, satu gagal 422; nomor TRX/INV/PO unik.
- Laporan: angka dashboard & laporan cocok dengan data transaksi; filter tanggal tidak bocor data di luar rentang.
- Keamanan: password & token tidak pernah muncul di respons; validasi semua input; tidak ada stok berubah di luar `InventoryContract`.

---

## 9. Definition of Done & Konvensi Kerja

Sebuah fase dianggap selesai jika:
1. Migration/seeder jalan dari `migrate:fresh --seed`.
2. Endpoint sesuai kontrak + format respons `{ data, message, meta }`.
3. Otorisasi role diterapkan dan diuji.
4. Feature/unit test untuk logika transaksi lulus (`php artisan test`).
5. Halaman frontend terkait berfungsi untuk role yang berhak, `npm run typecheck` dan `npm run lint` bersih.
6. Tidak ada perubahan stok di luar `InventoryContract` dan tidak ada perhitungan promo/poin di luar kontrak CRM.
7. Pull Request sudah direview dan di-merge ke `main`; `README.md`/dokumen diperbarui bila ada perubahan cara menjalankan atau keputusan desain.

---

## 10. Yang Diperlukan dari Pemilik Proyek

1. **Persetujuan keputusan desain §3** (terutama D3 aturan poin member, D4 promo, D5 diskon item, D6 uang diterima/kembalian).
2. **MySQL**: izin/tindakan memasang MySQL atau info kredensial server database yang akan dipakai (host, port, nama DB, user, password) — saat ini MySQL belum tersedia di mesin ini.
3. **Akun & akses GitHub**: pastikan mesin sudah login (`git config user.name`, `git config user.email`, kredensial push) agar bisa push branch/PR.
4. **Data awal swalayan (opsional)**: daftar kategori, contoh barang, daftar supplier/pelanggan, dan aturan promo/poin riil jika ada, untuk seeder demo.
5. **Konfirmasi target deployment** (lokal dulu / VPS / shared hosting) dan apakah ekspor Excel/PDF wajib untuk laporan akhir.
6. **Pembagian peran tim** (siapa mengerjakan modul apa) agar urutan branch dan review bisa disesuaikan.

Setelah poin 1–2 beres, pekerjaan bisa langsung mulai dari **Fase 0** (setup lingkungan) lalu **Fase 1** (`feat/auth`: migrasi 12 tabel, auth, RBAC, layout, UI kit).
