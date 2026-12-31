# Product Requirements Document (PRD)
# Sistem WebERP — Swalayan Hari Hari (PT Karya Ritel Mandiri)

| Atribut | Detail |
| --- | --- |
| **Nama Produk** | WebERP Swalayan Hari Hari |
| **Perusahaan Pengembang** | PT Karya Ritel Mandiri |
| **Klien / Pengguna** | Swalayan Hari Hari (Cabang Pusat JKT-01) |
| **Versi Dokumen** | 1.0 |
| **Tanggal** | 21 Desember 2026 |
| **Sumber Referensi** | [proposal_weberp_hari_hari.md](./proposal_weberp_hari_hari.md), [ARCHITECTURE.md](./ARCHITECTURE.md), Stitch Design Project `9294874780336093692` (*Swalayan Hari Hari WebERP*) |
| **Tech Stack** | Backend: Laravel 13 (PHP 8.5) · Frontend: React.js (Vite) · Database: MySQL (`db_hari_hari`) · Auth: Laravel Sanctum |

---

## 1. Ringkasan Eksekutif

**WebERP Swalayan Hari Hari** adalah aplikasi Enterprise Resource Planning (ERP) berbasis web yang dirancang untuk mengintegrasikan seluruh operasional ritel Swalayan Hari Hari dalam satu platform terpusat. Sistem ini menghubungkan pengelolaan master data barang & kategori, pengadaan dari supplier (SCM), manajemen pelanggan & promosi (CRM), transaksi kasir/POS & penerbitan invoice (Sales), buku besar mutasi stok (Inventory), serta pelaporan operasional (Reporting).

Berdasarkan proposal resmi dan rancangan antarmuka pada **Stitch Design**, setiap transaksi pembelian yang diterima atau penjualan yang diselesaikan di kasir secara otomatis memperbarui stok barang, mencatat riwayat pada `stock_mutations`, serta menghasilkan dokumen resmi (`orders`, `sales`, `invoices`) yang dapat diaudit dan diekspor.

---

## 2. Latar Belakang, Masalah, & Tujuan

### 2.1 Identifikasi Masalah
1. Data master (barang, kategori, supplier, pelanggan, dan pengguna) perlu tersimpan terstruktur dalam satu database relasional terpusat.
2. Pencatatan pembelian dan penerimaan barang dari supplier harus terhubung langsung dengan penambahan stok dan histori mutasi.
3. Transaksi penjualan di kasir (POS) membutuhkan pemindaian barcode, perhitungan diskon per item/transaksi, pilihan metode pembayaran, dan penerbitan struk/invoice yang konsisten.
4. Data pelanggan member dan non-member perlu dikelola agar riwayat belanja, poin loyalitas, dan program promosi dapat dipantau.
5. Manajemen membutuhkan laporan operasional (penjualan, pembelian, stok, mutasi, produk terlaris, pelanggan) yang akurat dengan dukungan ekspor Excel/PDF.
6. Antarmuka harus disesuaikan dengan peran pengguna agar setiap bagian hanya mengakses fitur sesuai tanggung jawabnya.

### 2.2 Tujuan & Indikator Keberhasilan
| Tujuan | Indikator Keberhasilan (Success Metrics) |
| --- | --- |
| Integritas stok otomatis | 100% transaksi penerimaan PO dan penjualan POS tercatat di `stock_mutations` tanpa selisih stok. |
| Efisiensi transaksi kasir | Proses checkout POS (scan barcode → bayar → cetak struk/invoice) berjalan real-time dengan sinkronisasi stok langsung. |
| Visibilitas stok minimum | Peringatan stok menipis/kritis tampil real-time di topbar & dashboard dengan tautan cepat pembuatan PO restok. |
| Konsistensi pelaporan | Seluruh 7 jenis laporan operasional dapat difilter berdasarkan periode/rentang tanggal dan diekspor ke Excel/PDF. |

---

## 3. Pengguna Sistem & Matriks Hak Akses (RBAC)

Sistem mendukung **5 peran pengguna (`users.role`)** yang dikelola melalui autentikasi Laravel Sanctum dan middleware RBAC:

| Peran (`users.role`) | Label UI | Tanggung Jawab Utama |
| --- | --- | --- |
| `admin` | Admin | Mengelola seluruh data master (kategori, barang, supplier, pelanggan, promosi, akun pengguna) dan akses penuh semua modul. |
| `kasir` | Kasir / Kepala Kasir | Melayani transaksi penjualan di Kasir (POS), scan barcode, memilih/mendaftarkan member, memproses pembayaran, dan mencetak struk/invoice. |
| `gudang` | Staf / Admin Gudang | Memeriksa ketersediaan stok, memantau peringatan stok minimum, mengonfirmasi penerimaan barang PO, dan memantau mutasi persediaan. |
| `pembelian` | Staf Purchasing / Pembelian | Mengelola profil supplier, membuat Purchase Order (PO), dan memantau status pengadaan barang. |
| `manajer` | Manajer Operasional | Memantau Dashboard Operasional, mutasi jual beli, serta meninjau dan mengekspor 7 laporan operasional. |

### Matriks Akses Modul

| Modul / Fitur | Admin | Kasir | Staf Gudang | Staf Pembelian | Manajer |
| --- | :---: | :---: | :---: | :---: | :---: |
| **Dashboard** (`/dashboard`) | ✅ | — | ✅ | ✅ | ✅ |
| **Jual Beli & Mutasi** (`/jual-beli`) | ✅ | — | ✅ | — | ✅ |
| **Inventaris** (`/inventaris`) | ✅ | — | ✅ | *Lihat Stok* | *Lihat* |
| **CRM Pelanggan** (`/crm`) | ✅ | *Pilih / Daftar Member* | — | — | *Lihat* |
| **SCM & Supplier** (`/scm`) | ✅ | — | *Penerimaan Barang* | ✅ | *Lihat* |
| **Kasir (POS)** (`/pos`) | ✅ | ✅ | — | — | — |
| **Laporan** (`/laporan`) | ✅ | — | *Stok & Mutasi* | *Pembelian* | ✅ |

---

## 4. Arsitektur Sistem & Model Data Inti

### 4.1 Arsitektur Aplikasi
Menggunakan pendekatan **Modular Monolith pragmatis** dengan pemisahan `backend/` (Laravel 13 REST API `/api/v1/...`) dan `frontend/` (React.js + Vite):
- **6 Modul Backend (`app/Modules/`)**: `Auth`, `Inventory`, `SCM`, `CRM`, `Sales`, dan `Reporting` (read-only).
- **Aturan Integritas Transaksi**:
  1. Seluruh perubahan `items.stok_sekarang` dari `SCM` (`ReceiveOrderAction`) dan `Sales` (`CheckoutSaleAction`) **wajib** melalui satu pintu `InventoryContract` (`RecordStockMutationAction`) di dalam `DB::transaction()`.
  2. Validasi dan perhitungan diskon promo serta penambahan poin loyalitas dari `Sales` **wajib** melalui `PromotionContract` (`CalculatePromoDiscountAction`, `AddMemberPointsAction`) milik modul `CRM`.

### 4.2 Database Inti (12 Tabel `db_hari_hari`)
1. `users`: Akun login, `role` (`admin`, `kasir`, `gudang`, `pembelian`, `manajer`), `status` (`aktif`, `nonaktif`).
2. `categories`: Pengelompokan produk (Sembako, Minuman, Makanan Instan, Bumbu Dapur, Perawatan Tubuh, dll.).
3. `suppliers`: Profil pemasok (`kode_supplier`, `nama_supplier`, `kontak_person`, `no_telepon`, `email`, `alamat`, `status`).
4. `items`: Master barang (`kode_barcode`, `nama_item`, `id_kategori`, `id_supplier`, `satuan`, `harga_beli`, `harga_jual`, `stok_awal`, `stok_sekarang`, `stok_minimum`).
5. `orders`: Header Purchase Order (`no_order`, `id_supplier`, `id_user`, `tanggal_order`, `total_order`, `status`: `pending | selesai | batal`, `keterangan`).
6. `order_details`: Rincian barang pada PO (`id_order`, `id_item`, `qty`, `harga_beli`, `subtotal`).
7. `customers`: Data pelanggan (`kode_customer`, `nama_customer`, `no_telepon`, `email`, `alamat`, `tipe_pelanggan`: `umum | member`, `poin_member`, `tanggal_daftar`).
8. `promotions`: Program diskon (`kode_promo`, `nama_promo`, `tipe_diskon`: `persen | nominal`, `nilai_diskon`, `min_belanja`, `target_pelanggan`: `semua | member`, `tanggal_mulai`, `tanggal_selesai`, `status`).
9. `sales`: Header transaksi penjualan POS (`no_transaksi`, `id_customer`, `id_user`, `tanggal_transaksi`, `total_belanja`, `id_promotion`, `diskon`, `total_bayar`, `metode_pembayaran`: `tunai | qris | transfer | debit`, `status`: `lunas | pending | batal`).
10. `sale_details`: Rincian item terjual (`id_sale`, `id_item`, `qty`, `harga_jual`, `subtotal`).
11. `invoices`: Dokumen resmi tagihan/struk penjualan (`no_invoice`, `id_sale`, `tanggal_invoice`, `jatuh_tempo`, `total_tagihan`, `status_pembayaran`: `belum_bayar | lunas | batal`).
12. `stock_mutations`: Buku besar kronologis perubahan stok (`id_item`, `jenis_mutasi`: `masuk | keluar`, `no_referensi`, `stok_awal`, `qty`, `stok_akhir`, `tanggal_mutasi`, `keterangan`).

### 4.3 Standar Penomoran Dokumen
- **Purchase Order**: `PO-YYYYMM-XXXX`
- **Transaksi Penjualan**: `TRX-YYYYMM-XXXX` (tampilan struk POS: `TRX/SHH/YYYYMM/XXXX`)
- **Invoice / Faktur**: `INV/SHH/YYYYMM/XXXX`

---

## 5. Spesifikasi Fungsional per Modul & Layar

### M0. Autentikasi & Shell Navigasi Global
- **Halaman Login**: Form `username`/`email` dan `password`, validasi input, pesan error kredensial, dan pengalihan otomatis ke halaman utama sesuai role.
- **Sidebar Navigasi**: Menampilkan identitas toko (*Swalayan Hari Hari — PT Karya Ritel Mandiri*) dan 7 menu utama yang difilter berdasarkan hak akses role: `Dashboard`, `Jual Beli`, `Inventaris`, `CRM Pelanggan`, `SCM & Supplier`, `Kasir (POS)`, dan `Laporan`.
- **Topbar Global**:
  - Informasi konteks cabang (`Cabang Pusat JKT-01`) dan periode buku aktif.
  - Pencarian global (SKU, no. faktur, PO, atau pihak terkait).
  - Badge peringatan real-time: indikator jumlah SKU stok menipis (mis. `12 Stok Menipis`) dan PO menunggu penerimaan (mis. `6 Menunggu Terima`).
  - Profil pengguna aktif beserta peran dan tombol logout.

---

### M1. Dashboard Operasional (`Dashboard WebERP`)
**Tujuan**: Memberikan ringkasan eksekutif kondisi penjualan, pembelian, stok, dan peringatan operasional secara real-time.

**Komponen & Kebutuhan Fungsional**:
1. **4 Kartu Ringkasan (KPI Cards)**:
   - **Total Penjualan**: Total omzet periode berjalan, jumlah faktur jual, dan persentase pertumbuhan.
   - **Ringkasan Pembelian**: Total nilai PO supplier periode berjalan, jumlah PO, dan jumlah PO menunggu penerimaan.
   - **Stok Tersedia**: Total unit tersedia, jumlah SKU aktif, dan estimasi nilai persediaan.
   - **Produk Stok Minimum**: Jumlah SKU di bawah batas aman (rincian *Kritis* vs *Menipis*) dengan badge `Perlu Restok`.
2. **Grafik Tren Penjualan & Pembelian**:
   - Grafik batang perbandingan omzet penjualan vs nilai pembelian dengan toggle filter: `7 Hari`, `30 Hari`, dan `12 Bulan`.
3. **Panel Peringatan Stok Minimum**:
   - Daftar SKU dengan stok terendah (kode SKU, nama produk, sisa stok vs stok minimum, badge status `Kritis`/`Menipis`).
   - Tombol aksi cepat **`Buat PO Restok`** yang mengarahkan langsung ke form pembuatan PO di modul SCM.
4. **Tabel Aktivitas Transaksi Terkini**:
   - Kolom: `Waktu`, `No. Faktur`, `Jenis` (Jual/Beli), `Pihak Terkait` (Pelanggan/Supplier), `Nilai Transaksi`, `Status`.
   - Tautan **`Buka Modul Jual Beli`** untuk audit detail.

---

### M2. Modul Jual Beli & Mutasi Stok (`Modul Jual Beli & Mutasi Stok`)
**Tujuan**: Memantau pergerakan stok masuk & keluar akibat transaksi jual beli serta memverifikasi faktur/invoice terkait.

**Komponen & Kebutuhan Fungsional**:
1. **3 Kartu Ringkasan Persediaan**:
   - **Stok Awal** (unit & nilai per awal periode).
   - **Total Transaksi Jual/Beli** (jumlah total transaksi, rincian jumlah Jual & Beli, total nilai).
   - **Stok Akhir** (posisi stok terkini & selisih unit bersih).
2. **Tabel Mutasi Stok (Buku Besar)**:
   - Filter berdasarkan pencarian (`kode SKU`, `nama barang`, `keterangan`), dropdown `Tanggal`, dan dropdown `Jenis` (`Semua Transaksi`, `Pembelian (Masuk)`, `Penjualan (Keluar)`).
   - Kolom: `Tanggal`, `Kode & Nama Barang`, `Stok Awal`, `Barang Masuk` (`+qty`), `Barang Keluar` (`-qty`), `Stok Akhir`, `Keterangan` (beserta nomor referensi PO/INV).
   - Aksi header: **`Ekspor Mutasi`**.
3. **Panel Pratinjau Invoice / Faktur Transaksi**:
   - Saat baris mutasi/transaksi diklik, panel kanan menampilkan pratinjau dokumen Invoice terkait: nomor invoice, tanggal, pihak terkait, tabel rincian (`Barang`, `Qty`, `Harga Satuan`, `Subtotal`), total tagihan, status pembayaran, dan tombol **`Cetak Invoice`**.

---

### M3. Manajemen Inventaris (`Manajemen Inventaris`)
**Tujuan**: Mengelola katalog produk, kategori, pencatatan stok masuk/keluar manual, dan pemantauan kondisi persediaan.

**Komponen & Kebutuhan Fungsional**:
1. **4 Kartu Ringkasan**: `Total Produk` (SKU aktif), `Total Stok Tersedia` (unit & persentase sehat), `Stok Minimum` (jumlah SKU perlu restok), `Total Kategori`.
2. **5 Tab Fungsional**:
   - **Tab 1 — Data Produk**:
     - Pencarian (kode SKU, barcode, nama produk), filter `Kategori`, filter `Status Stok` (`Tersedia`, `Stok Menipis`, `Kritis`, `Habis`), tombol `Reset Filter`.
     - Tabel kolom: `Kode Produk`, `Nama Produk`, `Kategori`, `Barcode`, `Harga`, `Jumlah Stok`, `Stok Minimum`, `Status`, `Aksi` (Lihat Detail, Edit, Hapus).
     - Paginasi daftar produk.
   - **Tab 2 — Kategori Produk**: Daftar kategori produk beserta jumlah SKU & total stok per kategori, serta fitur tambah/ubah kategori.
   - **Tab 3 — Barang Masuk**: Riwayat barang masuk (`Tanggal`, `Nomor Transaksi`, `Kode Produk`, `Nama Produk`, `Supplier`, `Jumlah Masuk`, `Petugas`, `Status`) + tombol **`Catat Barang Masuk`**.
   - **Tab 4 — Barang Keluar**: Riwayat barang keluar (`Tanggal`, `Nomor Transaksi`, `Kode Produk`, `Nama Produk`, `Jumlah Keluar`, `Jenis Pengeluaran`, `Petugas`, `Keterangan`) + tombol **`Catat Barang Keluar`**.
   - **Tab 5 — Laporan Persediaan**: Ringkasan stok per kategori, daftar produk stok minimum & habis, dan riwayat perubahan stok.
3. **Modal & Aksi Utama**:
   - **Modal Tambah/Edit Produk Baru**: Input kode SKU, barcode, nama produk, kategori, supplier utama, harga beli & harga jual, stok awal, stok minimum, catatan lokasi rak.
   - **Modal Detail Produk**: Menampilkan informasi lengkap SKU dan histori mutasi produk tersebut.
   - **Modal Catat Barang Masuk / Keluar**: Pencatatan penyesuaian atau mutasi stok non-POS yang tetap tercatat di `stock_mutations`.
   - **Export Laporan**: Mendukung **`Export Excel`** dan **`Export PDF`**.

---

### M4. CRM Pelanggan & Promosi (`CRM Pelanggan & SCM Supplier`)
**Tujuan**: Mengelola direktori pelanggan member & non-member, memantau poin loyalitas dan riwayat belanja, serta mengatur program promosi.

**Komponen & Kebutuhan Fungsional**:
1. **Direktori Pelanggan & Member**:
   - Pencarian berdasarkan nama pelanggan atau ID Member (`MBR-XXXX`).
   - Tabel kolom: `Nama` (beserta ID member & nomor telepon), `Status Member` (tier/tipe pelanggan: Umum, Reguler, Silver, Gold, Platinum), `Total Transaksi`, `Riwayat Belanja` (total nilai belanja), `Program Promo & Diskon Member`.
   - Tombol **`Tambah Member`** untuk mendaftarkan pelanggan baru ke tabel `customers`.
2. **Panel Detail Riwayat Transaksi Pelanggan**:
   - Muncul saat baris pelanggan dipilih: menampilkan nama, ID member, poin loyalitas (`poin_member`), program promo aktif yang berhak diikuti, serta tabel riwayat transaksi (`No. Faktur`, `Tanggal`, `Total`).
   - Tombol **`Terapkan Promo Member`** untuk mengaitkan/mengaktifkan promo pada pelanggan atau transaksi.
3. **Manajemen Promosi (`promotions`)**:
   - CRUD program promo: `kode_promo`, `nama_promo`, `tipe_diskon` (`persen` / `nominal`), `nilai_diskon`, `min_belanja`, `target_pelanggan` (`semua` / `member`), `tanggal_mulai`, `tanggal_selesai`, dan `status` (`aktif` / `nonaktif`).

---

### M5. Supply Chain Management (`Supply Chain Management`)
**Tujuan**: Mengelola data supplier, pembuatan Purchase Order (PO), pemantauan status pengiriman, hingga konfirmasi penerimaan barang ke gudang.

**Komponen & Kebutuhan Fungsional**:
1. **4 Kartu Ringkasan**: `Total Supplier` (terdaftar & aktif), `Pesanan Aktif`, `Menunggu Penerimaan` (perlu cek gudang), `Total Pengadaan Bulan Ini`.
2. **6 Tab Fungsional**:
   - **Tab 1 — Ringkasan SCM**: Grafik batang *Aktivitas Pengadaan 7 Hari Terakhir* (Dibuat vs Selesai), metrik status PO (Dibuat, Diproses, Selesai, Tertunda), dan tabel *Pesanan Terbaru*.
   - **Tab 2 — Data Supplier**: Pencarian supplier, tabel (`ID Supplier`, `Nama Supplier`, `Kontak`, `Nomor Telepon`, `Alamat`, `Total Transaksi`, `Status`, `Aksi`), dan tombol **`Tambah Supplier`**.
   - **Tab 3 — Pengadaan Barang**: Daftar PO (`Nomor PO`, `Tanggal Pesanan`, `Nama Supplier`, `Jumlah Produk`, `Total Pengadaan`, `Tanggal Estimasi`, `Status Pesanan`, `Aksi`) dan tombol **`Buat Purchase Order`**.
   - **Tab 4 — Status Pesanan**: Pelacakan progres PO aktif (`Nomor PO`, `Supplier`, `Produk Utama`, `Estimasi Tiba`, `Status`, `Pantau`).
   - **Tab 5 — Penerimaan Barang**: Daftar PO yang siap diperiksa gudang (`Nomor PO`, `Supplier`, `Tgl Pesan`, `Tgl Terima`, `Produk Dipesan`, `Dipesan`, `Diterima`, `Kondisi`, `Petugas`, `Status`) dan tombol **`Konfirmasi Penerimaan`**.
   - **Tab 6 — Riwayat Pengadaan**: Arsip seluruh PO selesai/batal beserta **`Export Excel`** dan **`Export PDF`**.
3. **Modal & Alur Bisnis Utama**:
   - **Modal Tambah Supplier Baru**: Form nama perusahaan (`PT ...`), nama PIC, nomor telepon, email, alamat gudang/kantor, catatan termin pembayaran.
   - **Modal Buat Purchase Order**: Pilih supplier, tanggal estimasi, daftar item & qty yang dipesan (auto-hitung subtotal & total PO), opsi `Simpan Draft` atau `Buat Pesanan`.
   - **Modal Konfirmasi Penerimaan Barang**: Staf gudang memverifikasi jumlah barang diterima dan kondisi barang. Saat dikonfirmasi, status PO berubah menjadi `selesai`, stok item bertambah otomatis, dan `stock_mutations` mencatat mutasi `masuk`.

---

### M6. Sales Management — Kasir (POS) (`Sales Management — Kasir (POS)`)
**Tujuan**: Melayani transaksi penjualan ritel secara cepat, akurat, terintegrasi dengan stok inventaris, CRM member, promo, dan penerbitan struk/invoice.

**Komponen & Kebutuhan Fungsional**:
1. **Header Terminal Kasir**:
   - Menampilkan `Terminal` (mis. Terminal Kasir #01 - Aktif), `Shift` (Pagi/Siang/Malam), `Kasir Bertugas`, dan timestamp real-time.
   - Switcher 2 Tab: **`Transaksi Kasir`** dan **`Riwayat Penjualan`**.
2. **Panel Kiri — Katalog Produk & Pemindaian Barcode**:
   - Input scan/cari barcode, kode SKU, atau nama produk + tombol **`Pindai`**.
   - Filter kategori cepat (`Semua Kategori`, `Sembako`, `Minuman`, `Makanan Instan`, dll.).
   - Tabel produk menampilkan `Kode SKU`, `Nama Produk`, `Barcode`, `Stok` (sinkron real-time), `Harga`, dan tombol tambah ke keranjang.
   - Validasi: Produk dengan stok `0` tidak dapat ditambahkan ke keranjang; qty keranjang tidak boleh melebihi stok tersedia.
3. **Panel Kanan — Keranjang Belanja & Pembayaran**:
   - Nomor transaksi otomatis (`TRX/SHH/YYYYMM/XXXX`), jumlah item, dan tombol **`Kosongkan`**.
   - Pemilih **Pelanggan (CRM)**: Dropdown `Pelanggan Umum (Non-Member)` atau pilih member terdaftar (otomatis mengecek promo member yang berlaku).
   - Daftar item di keranjang: kontrol `+`/`-` qty, hapus item, dan tombol **`Atur Diskon Produk`** (modal diskon per item dalam `Rp` atau `%`).
   - Ringkasan kalkulasi: `Total Harga Produk`, `Total Diskon Produk`, `Subtotal Setelah Diskon Produk`, input `Diskon Tambahan Transaksi` (`Rp`/`%` atau kode promo), dan `Total Akhir`.
   - **Metode Pembayaran**: Pilihan `Tunai`, `QRIS`, `Transfer` (dan `Debit`).
   - Untuk pembayaran `Tunai`: Tombol cepat nominal (`Uang Pas`, `Rp50.000`, `Rp100.000`, `Rp200.000`), input `Uang Diterima (Rp)`, dan perhitungan otomatis `Kembalian`.
   - Tombol utama **`Proses & Cetak Struk`**: Menyimpan `sales`, `sale_details`, `invoices`, mengurangi stok & mencatat `stock_mutations` (`keluar`), serta menambah poin member jika pelanggan terdaftar.
4. **Modal Preview Struk Penjualan & Tab Riwayat Penjualan**:
   - Menampilkan pratinjau struk/invoice resmi dengan tombol **`Cetak Struk`**, **`Unduh PDF`**, dan **`Transaksi Baru`**.
   - Tab `Riwayat Penjualan` menampilkan daftar transaksi kasir (`Tanggal & Waktu`, `Nomor Transaksi`, `Nama Kasir`, `Jumlah Produk`, `Total Diskon`, `Total Transaksi`, `Metode`, `Status`, `Aksi`) dengan filter tanggal & pencarian nomor transaksi.

---

### M7. Reporting Management — Laporan Operasional (`Reporting Management — Laporan Operasional`)
**Tujuan**: Menyajikan analisis dan laporan operasional lintas modul secara *read-only* dengan kemampuan filter dan ekspor.

**Komponen & Kebutuhan Fungsional**:
1. **Filter Global & KPI Ringkasan**:
   - Preset periode (`Bulan Ini`, `7 Hari Terakhir`, `Hari Ini`) + date range picker (`Mulai` – `Akhir`) + tombol **`Terapkan Filter`**.
   - 4 Kartu KPI: `Total Penjualan`, `Total Pembelian`, `Total Stok Tersedia`, `Total Transaksi`.
2. **7 Tab Laporan** (sesuai Proposal Bab 2.6.1 & Stitch Design):
   - **Ringkasan**: Grafik *Perbandingan Penjualan & Pembelian* (toggle `Harian`, `Mingguan`, `Bulanan`), panel *Akses Cepat Laporan*, dan *Top 5 Produk Terlaris*.
   - **Laporan Penjualan**: Filter kasir/metode pembayaran; kolom `Tanggal`, `Nomor Transaksi`, `Jumlah Produk`, `Nama Kasir`, `Metode Pembayaran`, `Total Penjualan`, `Status`.
   - **Laporan Pembelian**: Filter supplier/no. PO; kolom `Tanggal Pembelian`, `Nomor PO`, `Nama Supplier`, `Jumlah Produk`, `Total Pembelian`, `Status Pesanan`, `Tanggal Penerimaan`.
   - **Laporan Stok Barang**: Filter kategori/status stok; kolom `Kode SKU`, `Nama Produk`, `Kategori`, `Stok Saat Ini`, `Stok Minimum`, `Status Stok`.
   - **Barang Masuk & Keluar (Mutasi Stok)**: Filter jenis pergerakan; kolom `Tanggal`, `Nomor Transaksi`, `Kode SKU`, `Nama Produk`, `Jenis Pergerakan`, `Jumlah`, `Sumber / Tujuan`, `Petugas`.
   - **Produk Terlaris**: Peringkat SKU terlaris; kolom `Peringkat`, `Nama Produk`, `Kategori`, `Jumlah Terjual`, `Total Omzet`, `Kontribusi`.
   - **Riwayat Transaksi Pelanggan**: Aktivitas belanja member/pelanggan; kolom `Tanggal Transaksi`, `Nomor Transaksi`, `Nama Pelanggan`, `Jumlah Produk`, `Total Belanja`, `Metode`, `Status`, `Aksi`.
3. **Preview & Ekspor Laporan**:
   - Modal *Preview Laporan Operasional* dengan kop resmi *PT Karya Ritel Mandiri — Swalayan Hari Hari* dan tombol **`Export Excel`**, **`Export PDF`**, dan **`Cetak Laporan`**.

---

## 6. Spesifikasi Desain UI/UX (Stitch Design System)

Mengacu pada **Swalayan Hari Hari WebERP - Design System** di Stitch:
- **Tema & Estetika**: *Corporate / Modern Enterprise Light-Mode* yang mengutamakan keterbacaan angka (`tabular-nums`) dan kepadatan informasi yang tenang untuk operasional ritel.
- **Palet Warna Utama**:
  - Canvas / Background: Soft Slate (`#F8FAFC`)
  - Elevated Surface / Cards: Pure White (`#FFFFFF`)
  - Struktur & Tipografi Utama: Deep Navy (`#0F172A`)
  - Aksi Utama & Navigasi Aktif: Royal Blue (`#1D4ED8`)
  - Warna Semantik Status: *Emerald* (lunas, stok aman, barang masuk), *Amber* (pending, stok menipis), *Crimson* (batal, stok kritis/habis).
- **Resolusi Target**: Desktop-first (`1280px` – `1440px`), responsif pada layar tablet untuk terminal kasir.
- **Komponen Standar**: Sidebar tetap, topbar dengan search & notification badges, KPI cards, tabbed workspace, data table dengan filter/search/pagination, slide-over/side preview panel (untuk Invoice & Detail Member), serta modal form tervalidasi.

---

## 7. Kebutuhan Non-Fungsional (NFR)

1. **Keamanan & Otorisasi**:
   - Autentikasi berbasis token via Laravel Sanctum; password di-hash dengan bcrypt/argon2.
   - Setiap endpoint API `/api/v1/...` wajib terproteksi middleware role (RBAC) dan validasi FormRequest.
2. **Integritas Data & Transaksi**:
   - Operasi mutasi stok (`ReceiveOrderAction`, `CheckoutSaleAction`, penyesuaian stok manual) wajib atomik menggunakan `DB::transaction()` dengan *row locking* (`lockForUpdate()`) pada baris `items` untuk mencegah *race condition* atau stok negatif.
3. **Performa**:
   - Pencarian produk & pemindaian barcode di Kasir (POS) harus merespons cepat (< 300ms untuk katalog lokal) dengan indeks database pada `items.kode_barcode` dan `items.nama_item`.
   - Query laporan pada modul `Reporting` bersifat *read-only* dan menggunakan paginasi server-side untuk dataset besar.
4. **Auditabilitas**:
   - Setiap perubahan stok tidak boleh menghapus histori lama; seluruh pergerakan terekam permanen pada `stock_mutations` beserta `id_user` / petugas dan `no_referensi`.

---

## 8. Rencana Pengujian & Kriteria Penerimaan (Acceptance Criteria)

Mengacu pada skenario pengujian Proposal (Bab 3.2) yang diperluas dengan perilaku UI Stitch:

| ID | Modul | Skenario Pengujian | Kriteria Penerimaan (Expected Result) |
| --- | --- | --- | --- |
| **TC-01** | Inventaris | Admin menambah kategori dan produk baru via modal. | Data tersimpan di `categories` & `items`, tampil pada tabel Data Produk, dan KPI Total Produk bertambah. |
| **TC-02** | SCM | Staf pembelian membuat PO ke supplier. | Data tersimpan di `orders` (status `pending`) & `order_details` dengan nomor `PO-YYYYMM-XXXX`; stok belum bertambah. |
| **TC-03** | SCM & Inventaris | Staf gudang mengonfirmasi penerimaan barang PO. | Status `orders` menjadi `selesai`, `items.stok_sekarang` bertambah sesuai qty diterima, dan `stock_mutations` mencatat jenis `masuk`. |
| **TC-04** | POS & Sales | Kasir memindai barcode, memilih Tunai, dan klik *Proses & Cetak Struk*. | `sales` & `sale_details` tersimpan, `items.stok_sekarang` berkurang, `stock_mutations` mencatat `keluar`, `invoices` terbit, dan modal Preview Struk tampil. |
| **TC-05** | POS & Promo | Kasir menerapkan diskon per produk dan/atau promo aktif. | Nilai diskon dan `total_bayar` terhitung akurat; validasi `min_belanja` & periode promo terpenuhi. |
| **TC-06** | CRM & POS | Kasir mengaitkan transaksi dengan pelanggan Member. | `sales.id_customer` terisi, `poin_member` bertambah, dan transaksi muncul pada panel *Detail Riwayat Transaksi* di halaman CRM. |
| **TC-07** | Jual Beli | Manajer mengklik baris pada Tabel Mutasi Stok. | Panel kanan menampilkan pratinjau Invoice/Faktur yang sesuai dengan nomor referensi dan rincian itemnya. |
| **TC-08** | Reporting | Manajer memfilter periode dan mengekspor laporan. | 7 tab laporan menampilkan data teragregasi akurat sesuai rentang tanggal dan dapat diunduh sebagai Excel/PDF. |
| **TC-09** | Auth / RBAC | Pengguna login dengan role berbeda (Kasir, Gudang, Pembelian, Manajer). | Menu sidebar dan akses endpoint API dibatasi ketat sesuai Matriks Hak Akses pada Bagian 3. |

---

## 9. Ruang Lingkup Rilis & Tahapan Pengembangan

- **Fase 1 (MVP Core ERP)**:
  - Setup database `db_hari_hari` (12 tabel), Auth Sanctum & RBAC 5 role.
  - Modul `Inventory` (Master Produk, Kategori, Mutasi Stok) & `SCM` (Supplier, PO, Penerimaan Barang).
  - Modul `CRM` (Pelanggan Member/Umum, Promosi) & `Sales` (Kasir POS, Invoice/Struk).
  - Dashboard Operasional & Modul Jual Beli.
- **Fase 2 (Reporting & Ekspor)**:
  - Implementasi penuh 7 tab Laporan Operasional, grafik perbandingan, Preview Laporan, serta fitur Ekspor Excel & PDF.
- **Fase 3 (Hardening & UAT)**:
  - Pengujian skenario `TC-01` s.d. `TC-09`, optimasi indeks database, *automated backup* database, dan *User Acceptance Testing* bersama staf operasional Swalayan Hari Hari.
