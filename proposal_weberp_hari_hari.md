# PENGEMBANGAN SISTEM WEBERP OLEH PT KARYA RITEL MANDIRI PADA SWALAYAN HARI HARI

> **Logo:** PT Karya Ritel Mandiri

**Dosen Pengampu:**  
Agus Riyanto, M.Kom.

**Disusun oleh:**  
Kelompok 3

**PROGRAM STUDI SISTEM INFORMASI**  
**FAKULTAS INFORMATIKA DAN DESAIN**  
**UNIVERSITAS BINA INSANI**  
**KOTA BEKASI**  
**2026**

---

## KATA PENGANTAR

Puji syukur ke hadirat Tuhan Yang Maha Esa karena atas rahmat dan karunia-Nya proposal pengembangan sistem WebERP oleh PT Karya Ritel Mandiri pada Swalayan Hari Hari dapat disusun. Proposal ini menjelaskan rancangan sistem yang berfokus pada pengelolaan database, rantai pasok, hubungan pelanggan, invoice, laporan, serta antarmuka pengguna.

Penyusunan proposal ini bertujuan memberikan gambaran mengenai kebutuhan, ruang lingkup, rancangan modul, dan hubungan antarmodul yang akan dikembangkan. Rancangan disusun berdasarkan kebutuhan operasional perusahaan retail, terutama pengelolaan barang, pembelian, penjualan, persediaan, dan pelanggan.

Kami menyadari bahwa proposal ini masih dapat disempurnakan. Oleh karena itu, saran dan masukan sangat diharapkan agar rancangan sistem dapat menjadi lebih baik dan sesuai dengan kebutuhan Swalayan Hari Hari.

Bekasi, 18 Desember 2026

Kelompok 3

---

## DAFTAR ISI

- KATA PENGANTAR
- DAFTAR ISI
- **BAB I PENDAHULUAN**
  - 1.1 Latar Belakang
  - 1.2 Identifikasi Masalah
  - 1.3 Tujuan Proyek
  - 1.4 Manfaat Proyek
  - 1.5 Ruang Lingkup
- **BAB II PERANCANGAN SISTEM WEBERP**
  - 2.1 Gambaran Umum Sistem
  - 2.2 Database Module
    - 2.2.1 Relasi Antar Table
  - 2.3 Supply Chain Management (SCM)
    - 2.3.1 Tujuan SCM
    - 2.3.2 Fitur SCM
    - 2.3.3 Alur Proses SCM
  - 2.4 Customer Relationship Management (CRM)
    - 2.4.1 Tujuan CRM
    - 2.4.2 Fitur CRM
    - 2.4.3 Alur Proses CRM
  - 2.5 Invoice Management
    - 2.5.1 Informasi pada Invoice
    - 2.5.2 Proses Pembuatan Invoice
  - 2.6 Reporting Management
    - 2.6.1 Jenis Laporan
    - 2.6.2 Fitur Reporting
    - 2.6.3 Manfaat Laporan
  - 2.7 Modul UI/UX
    - 2.7.1 Rancangan Halaman dan Komponen
    - 2.7.2 Rancangan Navigasi
  - 2.9 Alur Proses Sistem *(pada isi dokumen tertulis 2.8)*
    - 2.9.1 Alur Pembelian dan Penerimaan Barang
    - 2.9.2 Alur Penjualan dan Invoice
    - 2.9.3 Alur CRM
    - 2.9.4 Alur Pelaporan
  - 2.10 Pengguna Sistem *(pada isi dokumen tertulis 2.9)*
- **BAB III RENCANA PENGEMBANGAN DAN PENUTUP**
  - 3.1 Teknologi yang Digunakan
  - 3.2 Tahapan Pengembangan *(tidak terdapat subbab terpisah pada isi dokumen)*
  - 3.3 Rencana Pengujian *(pada isi dokumen tertulis 3.2)*
  - 3.4 Kesimpulan *(pada isi dokumen tertulis 3.3)*
  - 3.5 Saran *(pada isi dokumen tertulis 3.4)*

---

## BAB I PENDAHULUAN

### 1.1 Latar Belakang

Perkembangan teknologi informasi mendorong perusahaan retail untuk memanfaatkan sistem digital dalam mengelola kegiatan operasional. Aktivitas retail mencakup pengelolaan barang, persediaan, pembelian dari supplier, transaksi penjualan, pelayanan pelanggan, serta penyusunan laporan. Seluruh aktivitas tersebut membutuhkan data yang akurat dan saling terhubung.

Swalayan Hari Hari merupakan perusahaan retail yang menyediakan berbagai kebutuhan sehari-hari, seperti makanan, minuman, bahan pokok, dan perlengkapan rumah tangga. Dalam kegiatan operasionalnya, perusahaan perlu memantau ketersediaan barang, mengelola pemasok, melayani transaksi pelanggan, serta mengetahui hasil penjualan dan pembelian.

PT Karya Ritel Mandiri mengusulkan pengembangan sistem WebERP berbasis web untuk mengintegrasikan kebutuhan tersebut dalam satu platform. Proposal ini memfokuskan rancangan pada enam bagian, yaitu database module, SCM, CRM, invoice management, reporting management, dan UI/UX. Sistem dirancang agar pencatatan pembelian dan penjualan terhubung dengan mutasi stok, data pelanggan, data supplier, serta laporan operasional.

### 1.2 Identifikasi Masalah

1. Data barang, kategori, supplier, pelanggan, dan pengguna perlu disimpan secara terstruktur dalam satu database.
2. Perusahaan membutuhkan pencatatan pembelian dan penerimaan barang yang terhubung dengan perubahan stok.
3. Transaksi penjualan perlu mencatat rincian barang, jumlah, harga, diskon, dan pembayaran secara konsisten.
4. Data pelanggan member dan nonmember perlu dikelola agar riwayat transaksi dan program promosi dapat dipantau.
5. Invoice dan laporan operasional perlu dihasilkan berdasarkan data transaksi yang tersimpan.
6. Antarmuka sistem perlu disesuaikan dengan kebutuhan admin, kasir, staf gudang, staf pembelian, dan manajer.

### 1.3 Tujuan Proyek

1. Mengusulkan rancangan database yang mendukung pengelolaan data utama dan transaksi Swalayan Hari Hari.
2. Merancang SCM untuk mengelola supplier, pembelian, dan penerimaan barang.
3. Merancang CRM untuk mengelola data pelanggan, status member, riwayat belanja, dan promosi.
4. Merancang pembuatan invoice berdasarkan transaksi yang tersimpan.
5. Menyediakan rancangan laporan penjualan, pembelian, persediaan, dan aktivitas pelanggan.
6. Merancang UI/UX yang mudah dipahami sesuai peran dan kebutuhan pengguna.

### 1.4 Manfaat Proyek

1. Bagi perusahaan, sistem diharapkan membantu pengelolaan data dan transaksi secara terpusat, meningkatkan ketertelusuran pergerakan stok, serta menyediakan informasi untuk evaluasi operasional.
2. Bagi pengguna, sistem diharapkan mempermudah pekerjaan kasir, staf gudang, staf pembelian, admin, dan manajer melalui fitur yang disesuaikan dengan tugas masing-masing.
3. Bagi mahasiswa, proyek ini menjadi sarana untuk memahami penerapan sistem ERP, perancangan database relasional, integrasi proses bisnis, serta perancangan antarmuka aplikasi.

### 1.5 Ruang Lingkup

Ruang lingkup proposal meliputi rancangan enam modul utama. Database menggunakan 12 tabel inti yang telah ditentukan. Proses bisnis yang dibahas mencakup pembelian barang dari supplier, penerimaan barang, pengelolaan stok, penjualan melalui kasir, pencatatan pelanggan, penerbitan invoice, serta penyajian laporan. Detail implementasi teknis seperti struktur kolom, tipe data, validasi, dan relasi final akan ditetapkan pada tahap desain database dan pengembangan.

---

## BAB II PERANCANGAN SISTEM WEBERP

### 2.1 Gambaran Umum Sistem

WebERP Swalayan Hari Hari merupakan sistem informasi berbasis web yang dirancang untuk mengintegrasikan data dan proses operasional retail. Sistem menggunakan satu database terpusat sehingga data barang, supplier, pelanggan, transaksi, invoice, promosi, dan mutasi stok dapat saling terhubung.

Rancangan modul jual beli mencakup pencatatan stok awal, transaksi pembelian atau penjualan, dan stok akhir. Setiap transaksi yang telah dikonfirmasi menghasilkan keluaran berupa invoice atau dokumen transaksi serta catatan pada tabel mutasi stok. Dengan demikian, perubahan persediaan dapat ditelusuri berdasarkan aktivitas yang menyebabkannya.

### 2.2 Database Module

Database Module berfungsi sebagai pusat penyimpanan seluruh informasi yang digunakan oleh WebERP. Rancangan awal menggunakan 12 tabel inti. Setiap tabel memiliki tanggung jawab tertentu dan saling berhubungan melalui primary key dan foreign key. Nama kolom, tipe data, serta aturan relasi secara rinci akan ditentukan pada tahap perancangan fisik database.

| No. | Nama Tabel | Fungsi dan Data yang Disimpan |
| --- | --- | --- |
| 1 | `categories` | Menyimpan kategori barang, seperti makanan, minuman, bahan pokok, dan perlengkapan rumah tangga. Digunakan untuk mengelompokkan produk. |
| 2 | `suppliers` | Menyimpan profil distributor atau pemasok, seperti nama supplier, alamat, nomor kontak, dan informasi terkait. |
| 3 | `customers` | Menyimpan data pelanggan serta penanda status pelanggan, yaitu member atau nonmember. |
| 4 | `items` | Menyimpan data barang yang dijual, termasuk identitas produk, kategori, harga, jumlah stok saat ini, dan batas stok minimum. |
| 5 | `orders` | Menyimpan informasi utama transaksi pembelian barang dari supplier, seperti nomor dokumen, supplier, tanggal, dan status pembelian. |
| 6 | `orders_details` | Mencatat rincian barang pada setiap transaksi pembelian, termasuk produk, jumlah unit, dan harga pembelian satuan. |
| 7 | `sales` | Menyimpan informasi utama setiap transaksi penjualan di kasir, seperti nomor transaksi, tanggal, pelanggan jika tersedia, kasir, dan total transaksi. |
| 8 | `sales_details` | Menyimpan rincian barang dalam transaksi penjualan, termasuk produk, jumlah unit, harga satuan, serta diskon per produk jika diterapkan. |
| 9 | `invoices` | Menyimpan informasi dokumen atau struk resmi yang diterbitkan berdasarkan transaksi penjualan. |
| 10 | `stock_mutations` | Mencatat seluruh perubahan stok secara kronologis, baik barang masuk dari pembelian maupun barang keluar dari penjualan, termasuk jumlah dan referensi transaksi. |
| 11 | `users` | Menyimpan akun login pengguna dan jenis peran, seperti admin, kasir, staf gudang, staf pembelian, dan manajer. |
| 12 | `promotions` | Menyimpan pengaturan promosi, seperti nama program, jenis diskon, nilai diskon, periode berlaku, dan ketentuan promosi. |

Hubungan utama antartabel dirancang sebagai berikut:

1. `categories` berhubungan dengan `items` karena setiap barang dikelompokkan ke dalam kategori.
2. `suppliers` berhubungan dengan `orders` karena setiap pembelian dilakukan kepada supplier tertentu.
3. `orders` berhubungan dengan `orders_detail` karena satu dokumen pembelian dapat memuat banyak jenis barang.
4. `items` berhubungan dengan `orders_detail` dan `sales_detail` untuk menunjukkan barang yang dibeli dan dijual.
5. `sales` berhubungan dengan `sales_detail` karena satu transaksi penjualan dapat memuat banyak barang.
6. `customers` dapat dihubungkan dengan `sales` untuk menyimpan transaksi pelanggan yang teridentifikasi, termasuk member.
7. `sales` menjadi dasar penerbitan invoice.
8. `stock_mutations` mencatat perubahan stok yang bersumber dari penerimaan pembelian dan penjualan.
9. `users` dihubungkan dengan aktivitas transaksi untuk mengetahui pengguna yang memproses aktivitas tersebut.
10. `promotions` digunakan oleh proses penjualan untuk menerapkan promosi sesuai ketentuan yang berlaku.

Catatan rancangan: tabel `users` menyimpan peran pengguna. Pengaturan hak akses pada aplikasi mengikuti peran tersebut. Status member dan nonmember disimpan pada data pelanggan sesuai rancangan tabel `customers`, sehingga rancangan inti tetap menggunakan 12 tabel yang telah ditentukan.

#### 2.2.1 Relasi Antar Table

> *Lampiran gambar pada dokumen asli menampilkan diagram relasi (Designer phpMyAdmin) database `db_hari_hari` dengan 12 tabel.*

```mermaid
erDiagram
    categories ||--o{ items : "id_kategori"
    suppliers ||--o{ items : "id_supplier"
    suppliers ||--o{ orders : "id_supplier"
    users ||--o{ orders : "id_user"
    orders ||--o{ order_details : "id_order"
    items ||--o{ order_details : "id_item"
    items ||--o{ stock_mutations : "id_item"
    items ||--o{ sale_details : "id_item"
    customers ||--o{ sales : "id_customer"
    users ||--o{ sales : "id_user"
    promotions ||--o{ sales : "id_promotion"
    sales ||--o{ sale_details : "id_sale"
    sales ||--o{ invoices : "id_sale"

    categories {
        int id_kategori PK
        varchar nama_kategori
        timestamp created_at
        timestamp updated_at
    }
    suppliers {
        int id_supplier PK
        varchar kode_supplier
        varchar nama_supplier
        varchar kontak_person
        varchar no_telepon
        varchar email
        text alamat
        enum status "aktif, nonaktif"
        timestamp created_at
        timestamp updated_at
    }
    customers {
        int id_customer PK
        varchar kode_customer
        varchar nama_customer
        varchar no_telepon
        varchar email
        text alamat
        enum tipe_pelanggan "umum, member"
        int poin_member
        date tanggal_daftar
        timestamp created_at
        timestamp updated_at
    }
    items {
        int id_item PK
        varchar kode_barcode
        varchar nama_item
        int id_kategori FK
        int id_supplier FK
        varchar satuan
        decimal harga_beli
        decimal harga_jual
        int stok_awal
        int stok_sekarang
        int stok_minimum
        timestamp created_at
        timestamp updated_at
    }
    orders {
        int id_order PK
        varchar no_order
        int id_supplier FK
        int id_user FK
        datetime tanggal_order
        decimal total_order
        enum status "pending, selesai, batal"
        text keterangan
        timestamp created_at
        timestamp updated_at
    }
    order_details {
        int id_order_detail PK
        int id_order FK
        int id_item FK
        int qty
        decimal harga_beli
        decimal subtotal
    }
    sales {
        int id_sale PK
        varchar no_transaksi
        int id_customer FK
        int id_user FK
        datetime tanggal_transaksi
        decimal total_belanja
        int id_promotion FK
        decimal diskon
        decimal total_bayar
        enum metode_pembayaran "tunai, qris, transfer, debit"
        enum status "lunas, pending, batal"
        timestamp created_at
        timestamp updated_at
    }
    sale_details {
        int id_sale_detail PK
        int id_sale FK
        int id_item FK
        int qty
        decimal harga_jual
        decimal subtotal
    }
    invoices {
        int id_invoice PK
        varchar no_invoice
        int id_sale FK
        datetime tanggal_invoice
        date jatuh_tempo
        decimal total_tagihan
        enum status_pembayaran "belum_bayar, lunas, batal"
        timestamp created_at
        timestamp updated_at
    }
    stock_mutations {
        int id_mutasi PK
        int id_item FK
        enum jenis_mutasi "masuk, keluar"
        varchar no_referensi
        int stok_awal
        int qty
        int stok_akhir
        datetime tanggal_mutasi
        varchar keterangan
    }
    users {
        int id_user PK
        varchar nama_lengkap
        varchar username
        varchar email
        varchar password
        enum role "admin, kasir, gudang"
        enum status "aktif, nonaktif"
        timestamp created_at
        timestamp updated_at
    }
    promotions {
        int id_promotion PK
        varchar kode_promo
        varchar nama_promo
        enum tipe_diskon "persen, nominal"
        decimal nilai_diskon
        decimal min_belanja
        enum target_pelanggan "semua, member"
        date tanggal_mulai
        date tanggal_selesai
        enum status "aktif, nonaktif"
        timestamp created_at
        timestamp updated_at
    }
```

### 2.3 Supply Chain Management (SCM)

Supply Chain Management (SCM) merupakan pengelolaan aliran barang dan informasi dari supplier hingga barang tersedia untuk dijual kepada pelanggan. Pada WebERP Swalayan Hari Hari, SCM berfokus pada pengelolaan profil supplier, perencanaan kebutuhan barang, pencatatan pembelian, pemantauan pesanan, dan penerimaan barang.

#### 2.3.1 Tujuan SCM

1. Menyimpan informasi supplier secara terpusat dan mudah ditelusuri.
2. Membantu bagian pembelian mengetahui kebutuhan barang berdasarkan kondisi stok dan batas stok minimum.
3. Mencatat pembelian barang melalui dokumen `orders` dan rincian `orders_detail`.
4. Memantau barang yang dipesan dan memastikan penerimaan barang tercatat.
5. Memperbarui stok setelah barang diterima dan mencatatnya pada `stock_mutations`.

#### 2.3.2 Fitur SCM

| Fitur | Penjelasan |
| --- | --- |
| Data supplier | Menampilkan dan mengelola profil supplier yang memasok barang ke swalayan. |
| Pemantauan stok minimum | Menampilkan barang yang jumlah stoknya mencapai atau berada di bawah batas minimum sebagai bahan pertimbangan pembelian. |
| Pencatatan pembelian | Membuat dokumen pembelian pada tabel `orders` dan mencatat setiap barang pada `orders_detail`. |
| Penerimaan barang | Memeriksa kesesuaian barang yang diterima dengan rincian pesanan sebelum stok diperbarui. |
| Riwayat pengadaan | Menampilkan riwayat pembelian berdasarkan supplier, tanggal, nomor dokumen, dan status. |

#### 2.3.3 Alur Proses SCM

1. Staf gudang atau staf pembelian memeriksa stok barang.
2. Jika stok perlu ditambah, staf pembelian memilih supplier yang sesuai.
3. Staf pembelian membuat dokumen pembelian dan mengisi rincian barang yang dipesan.
4. Barang diterima dan diperiksa berdasarkan dokumen pembelian.
5. Setelah penerimaan dikonfirmasi, sistem menambah stok barang dan mencatat barang masuk pada `stock_mutations`.
6. Riwayat pembelian dapat dilihat kembali melalui data `orders` dan `orders_detail`.

### 2.4 Customer Relationship Management (CRM)

Customer Relationship Management (CRM) merupakan pendekatan untuk mengelola informasi dan hubungan perusahaan dengan pelanggan. Pada WebERP Hari Hari, CRM digunakan untuk mengelola data pelanggan, membedakan member dan nonmember, melihat riwayat pembelian, serta mendukung pengelolaan promosi.

#### 2.4.1 Tujuan CRM

1. Menyimpan data pelanggan secara terpusat.
2. Membedakan pelanggan member dan nonmember.
3. Menyediakan riwayat transaksi pelanggan yang teridentifikasi.
4. Mendukung pemberian promosi atau diskon sesuai ketentuan.
5. Membantu perusahaan memahami pola pembelian pelanggan melalui riwayat transaksi.

#### 2.4.2 Fitur CRM

| Fitur | Penjelasan |
| --- | --- |
| Data pelanggan | Mengelola identitas dan informasi kontak pelanggan pada tabel `customers`. |
| Status keanggotaan | Menampilkan status member atau nonmember berdasarkan data pelanggan. |
| Riwayat belanja | Menampilkan transaksi penjualan pelanggan melalui hubungan `customers`, `sales`, dan `sales_detail`. |
| Pengelolaan promosi | Mengatur program diskon melalui tabel `promotions`, termasuk periode dan ketentuannya. |
| Promosi untuk pelanggan | Mendukung penerapan penawaran sesuai program yang aktif dan aturan yang ditetapkan perusahaan. |

#### 2.4.3 Alur Proses CRM

1. Pelanggan didaftarkan ke dalam sistem apabila ingin memiliki data pelanggan atau menjadi member.
2. Data pelanggan disimpan dan status keanggotaannya ditentukan.
3. Saat transaksi berlangsung, kasir dapat menghubungkan transaksi dengan data pelanggan jika pelanggan teridentifikasi.
4. Transaksi tersimpan dan dapat ditampilkan sebagai riwayat belanja pelanggan.
5. Admin mengelola program promosi dan ketentuannya melalui modul promosi.
6. Informasi transaksi dan promosi dapat digunakan sebagai bahan evaluasi pelayanan pelanggan.

### 2.5 Invoice Management

Invoice Management merupakan modul untuk menghasilkan dan menyimpan dokumen transaksi penjualan. Invoice diterbitkan berdasarkan transaksi pada tabel `sales` dan rincian barang pada `sales_detail`. Invoice menjadi bukti transaksi yang memuat informasi pembelian pelanggan.

#### 2.5.1 Informasi pada Invoice

1. Nomor invoice atau nomor transaksi.
2. Tanggal dan waktu transaksi.
3. Informasi kasir yang memproses transaksi.
4. Informasi pelanggan apabila transaksi dihubungkan dengan data customer.
5. Daftar barang, jumlah, harga satuan, dan diskon per barang jika ada.
6. Subtotal, total diskon, total pembayaran, dan metode pembayaran apabila data pembayaran tersedia pada implementasi.
7. Informasi toko sebagai identitas penerbit invoice.

#### 2.5.2 Proses Pembuatan Invoice

1. Kasir memasukkan atau memindai barang ke dalam keranjang transaksi.
2. Sistem mengambil nama barang dan harga dari data `items`.
3. Kasir memasukkan jumlah barang dan diskon per produk jika diperbolehkan.
4. Sistem menghitung subtotal dan total transaksi serta menerapkan promosi yang memenuhi ketentuan.
5. Setelah transaksi diselesaikan, data utama tersimpan pada `sales` dan rincian barang tersimpan pada `sales_detail`.
6. Sistem menerbitkan invoice dan menyimpan informasi dokumennya pada tabel `invoice`.
7. Invoice dapat ditampilkan kembali atau dicetak sebagai bukti transaksi.

Invoice penjualan dibedakan dari dokumen pembelian. Dokumen pembelian supplier disimpan melalui `orders` dan `orders_detail`. Tabel `invoice` pada rancangan 12 tabel difokuskan untuk menyimpan dokumen atau struk resmi penjualan.

### 2.6 Reporting Management

Reporting Management berfungsi mengolah data dari modul pembelian, penjualan, persediaan, supplier, dan pelanggan menjadi informasi yang dapat digunakan untuk memantau kegiatan operasional. Laporan dihasilkan berdasarkan data transaksi yang tersimpan agar hasilnya konsisten dengan aktivitas sistem.

#### 2.6.1 Jenis Laporan

| Jenis Laporan | Sumber Data | Informasi yang Ditampilkan |
| --- | --- | --- |
| Laporan penjualan | `sales`, `sales_detail`, `items` | Total transaksi, tanggal, barang terjual, kuantitas, nilai penjualan, dan diskon. |
| Laporan pembelian | `orders`, `orders_detail`, `suppliers`, `items` | Nomor pembelian, supplier, tanggal, daftar barang, kuantitas, dan nilai pembelian. |
| Laporan persediaan | `items`, `categories` | Daftar barang, kategori, stok saat ini, dan batas stok minimum. |
| Laporan mutasi stok | `stock_mutations`, `items` | Riwayat barang masuk, barang keluar, perubahan stok, tanggal, dan referensi transaksi. |
| Laporan produk terlaris | `sales`, `sales_detail`, `items` | Barang dengan jumlah penjualan tertinggi pada periode tertentu. |
| Laporan pelanggan | `customers`, `sales`, `sales_detail` | Riwayat transaksi pelanggan dan ringkasan aktivitas pembelian. |
| Laporan promosi | `promotions`, `sales`, `sales_detail` | Informasi promosi yang tersedia dan transaksi yang menggunakan promosi apabila penerapannya dicatat. |

#### 2.6.2 Fitur Reporting

1. Filter laporan berdasarkan rentang tanggal.
2. Pencarian berdasarkan nama barang, nomor transaksi, atau supplier sesuai jenis laporan.
3. Ringkasan data dalam bentuk tabel dan indikator pada dashboard.
4. Pengurutan data berdasarkan tanggal, jumlah, atau nilai transaksi.
5. Ekspor laporan ke format Excel atau PDF apabila fitur tersebut diterapkan.

#### 2.6.3 Manfaat Laporan

Laporan membantu manajer memantau perkembangan penjualan, mengetahui kebutuhan pengadaan, mengawasi stok minimum, menelusuri pergerakan barang, dan mengevaluasi aktivitas pelanggan. Informasi tersebut dapat menjadi bahan pertimbangan dalam pengambilan keputusan operasional.

### 2.7 Modul UI/UX

Modul UI/UX dirancang untuk memastikan sistem mudah digunakan oleh setiap bagian Swalayan Hari Hari. User Interface (UI) berfokus pada tampilan visual dan komponen interaksi, sedangkan User Experience (UX) berfokus pada kemudahan pengguna dalam menyelesaikan tugas.

#### 2.7.1 Rancangan Halaman dan Komponen

| Halaman | Komponen dan Fungsi |
| --- | --- |
| Login | Form email atau username dan kata sandi, validasi input, serta informasi kesalahan login. |
| Dashboard | Ringkasan penjualan, pembelian, jumlah barang, stok minimum, dan aktivitas terbaru. |
| Jual Beli | Menampilkan stok awal, transaksi pembelian dan penjualan, serta stok akhir. Menghasilkan invoice dan tabel mutasi stok sebagai catatan perubahan persediaan. |
| Inventaris | Mengelola kategori dan data barang, kode atau barcode, harga, stok saat ini, batas stok minimum, serta informasi ketersediaan barang. |
| CRM Pelanggan | Mengelola data pelanggan, status member dan nonmember, detail pelanggan, riwayat transaksi, serta pengaturan promosi. |
| SCM & Supplier | Mengelola profil supplier, pencatatan pesanan pembelian, rincian barang yang dipesan, status pesanan, penerimaan barang, dan riwayat pembelian. |
| Kasir (POS) | Melayani transaksi penjualan melalui pencarian atau pemindaian barcode, keranjang belanja, pengaturan jumlah barang, diskon per produk, perhitungan total, pembayaran, dan penerbitan struk. |
| Laporan | Menampilkan laporan penjualan, pembelian, persediaan, mutasi stok, produk terlaris, dan aktivitas pelanggan berdasarkan periode tertentu. Mendukung ekspor Excel atau PDF. |

#### 2.7.2 Rancangan Navigasi

Navigasi utama dirancang menggunakan sidebar untuk mengelompokkan halaman berdasarkan aktivitas. Bagian yang direncanakan meliputi Dashboard, Jual Beli, Inventaris, CRM Pelanggan, SCM & Supplier, Kasir (POS), Laporan.

**A. Dashboard**  
> *Mockup menampilkan Dashboard Operasional dengan kartu ringkasan (Total Penjualan, Ringkasan Pembelian, Stok Tersedia, Produk Stok Minimum), grafik batang Tren Penjualan & Pembelian (7 Hari / 30 Hari / 12 Bulan), panel Peringatan Stok Minimum, dan tabel Aktivitas Transaksi Terkini.*

**B. Jual Beli**  
> *Mockup menampilkan Modul Jual Beli & Mutasi Stok dengan kartu ringkasan (Stok Awal, Total Transaksi Jual Beli, Stok Akhir), filter tanggal/jenis mutasi, Tabel Mutasi Stok, dan panel pratinjau Invoice / Faktur Transaksi beserta tombol Cetak Invoice dan Ekspor Mutasi.*

**C. Inventaris**  
> *Mockup menampilkan Manajemen Inventaris dengan kartu ringkasan (Total Produk, Total Stok Tersedia, Stok Minimum, Total Kategori), tab (Data Produk, Kategori Produk, Barang Masuk, Barang Keluar, Laporan Persediaan), pencarian/filter, tombol Export Laporan & Tambah Produk, serta tabel daftar produk.*

**D. CRM Pelanggan**  
> *Mockup menampilkan Manajemen Pelanggan & Rantai Pasok (tab CRM Pelanggan & Member / SCM & Supplier), Direktori Pelanggan & Member dengan tombol Tambah Member, serta panel Detail Riwayat Transaksi, poin loyalitas, dan tombol Terapkan Promo Member.*

**E. SCM & Supplier**  
> *Mockup menampilkan Supply Chain Management dengan kartu ringkasan (Total Supplier, Pesanan Aktif, Menunggu Penerimaan, Total Pengadaan Bulan Ini), tab (Ringkasan SCM, Data Supplier, Pengadaan Barang, Status Pesanan, Penerimaan Barang, Riwayat Pengadaan), grafik Aktivitas Pengadaan 7 Hari Terakhir, status PO, dan tabel Pesanan Terbaru.*

**F. Kasir (POS)**  
> *Mockup menampilkan halaman Kasir (POS) dengan informasi terminal/kasir, pencarian/pemindaian barcode di panel Katalog Produk, panel Keranjang Belanja (pelanggan member/nonmember, diskon per produk, diskon tambahan), pilihan metode pembayaran (Tunai, QRIS, Transfer), input uang diterima & kembalian, serta tombol Proses & Cetak Struk.*

**G. Laporan**  
> *Mockup menampilkan Laporan Operasional dengan tombol Export Laporan, filter periode/rentang tanggal, kartu ringkasan (Total Penjualan, Total Pembelian, Total Stok Tersedia, Total Transaksi), tab jenis laporan, grafik Perbandingan Penjualan & Pembelian, dan panel Akses Cepat Laporan.*

### 2.8 Alur Proses Sistem

#### 2.8.1 Alur Pembelian dan Penerimaan Barang

Pemeriksaan stok → Identifikasi kebutuhan barang → Pemilihan supplier → Pembuatan dokumen `orders` → Pengisian `orders_detail` → Penerimaan dan pemeriksaan barang → Pembaruan stok → Pencatatan `stock_mutations`.

#### 2.8.2 Alur Penjualan dan Invoice

Pelanggan memilih barang → Kasir memindai atau mencari barang → Barang masuk ke keranjang → Pengaturan jumlah dan diskon → Perhitungan total → Penyelesaian pembayaran → Penyimpanan `sales` dan `sales_detail` → Pengurangan stok → Pencatatan `stock_mutations` → Penerbitan invoice.

#### 2.8.3 Alur CRM

Pendaftaran atau pencarian pelanggan → Pemeriksaan status member → Pengaitan pelanggan dengan transaksi → Penyimpanan riwayat belanja → Pengelolaan promosi → Evaluasi aktivitas pelanggan.

#### 2.8.4 Alur Pelaporan

Pengumpulan data transaksi dan persediaan → Pemilihan jenis dan periode laporan → Pengolahan data → Penyajian tabel dan ringkasan → Ekspor atau pencetakan laporan jika diperlukan.

### 2.9 Pengguna Sistem

| Pengguna | Tanggung Jawab Utama |
| --- | --- |
| Admin | Mengelola data master, kategori, barang, supplier, pelanggan, promosi, dan akun pengguna. |
| Kasir | Mencari atau memindai barang, mengelola keranjang, memproses pembayaran, dan menerbitkan invoice. |
| Staf Gudang | Memeriksa stok, mengonfirmasi penerimaan barang, serta memantau mutasi persediaan. |
| Staf Pembelian | Mengelola data supplier, membuat dokumen pembelian, dan memantau proses pengadaan. |
| Manajer | Memantau dashboard dan laporan penjualan, pembelian, persediaan, serta aktivitas operasional. |

Setiap pengguna masuk menggunakan akun pada tabel `users`. Sistem menerapkan pembatasan menu dan tindakan berdasarkan peran pengguna agar setiap bagian hanya mengakses fungsi yang sesuai dengan tanggung jawabnya.

---

## BAB III RENCANA PENGEMBANGAN DAN PENUTUP

### 3.1 Teknologi yang Digunakan

Teknologi yang direncanakan untuk pengembangan WebERP mengikuti rancangan pada proposal sebelumnya. Pemilihan teknologi dapat disesuaikan kembali berdasarkan kebutuhan implementasi dan kesiapan tim.

| Bagian | Teknologi | Kegunaan |
| --- | --- | --- |
| Database | MySQL | Menyimpan data master, transaksi, invoice, promosi, dan mutasi stok. |
| Front End | React.js | Membangun antarmuka dan interaksi pengguna pada aplikasi web. |
| Back End | Laravel 13 (PHP 8.5) | Mengelola logika bisnis, validasi, autentikasi, dan komunikasi dengan database. |

### 3.2 Rencana Pengujian

| No. | Skenario Pengujian | Hasil yang Diharapkan |
| --- | --- | --- |
| 1 | Admin menambahkan kategori dan barang. | Data tersimpan dan tampil pada daftar kategori serta barang. |
| 2 | Staf pembelian membuat pesanan kepada supplier. | Data `orders` dan `orders_detail` tersimpan dengan benar. |
| 3 | Staf gudang mengonfirmasi penerimaan barang. | Stok bertambah dan mutasi barang masuk tercatat. |
| 4 | Kasir menyelesaikan transaksi penjualan. | Data `sales` dan `sales_detail` tersimpan, stok berkurang, dan invoice diterbitkan. |
| 5 | Kasir menerapkan diskon pada salah satu barang. | Nilai diskon dan total transaksi dihitung sesuai ketentuan. |
| 6 | Kasir menghubungkan transaksi dengan pelanggan member. | Transaksi tercatat pada riwayat pelanggan yang sesuai. |
| 7 | Admin mengatur promosi. | Data promosi tersimpan dan dapat digunakan sesuai periode serta ketentuan. |
| 8 | Manajer membuka laporan berdasarkan periode. | Laporan menampilkan data sesuai transaksi dan periode yang dipilih. |
| 9 | Pengguna dengan peran berbeda membuka menu sistem. | Menu dan tindakan yang tersedia mengikuti peran pengguna. |

Pengujian dilakukan setelah fitur tersedia. Hasil yang tercantum dalam tabel merupakan hasil yang diharapkan, bukan hasil pengujian yang telah dilaksanakan.

### 3.3 Kesimpulan

Proposal pengembangan WebERP oleh PT Karya Ritel Mandiri pada Swalayan Hari Hari menawarkan rancangan sistem berbasis web yang mengintegrasikan enam bagian utama, yaitu Database Module, Supply Chain Management, Customer Relationship Management, Invoice Management, Reporting Management, dan UI/UX.

Database dirancang menggunakan 12 tabel inti untuk menyimpan data kategori, supplier, pelanggan, barang, pembelian, penjualan, invoice, mutasi stok, pengguna, dan promosi. Integrasi antarmodul memungkinkan pembelian yang diterima menambah persediaan, penjualan mengurangi persediaan, transaksi pelanggan tersimpan sebagai riwayat, serta data operasional digunakan untuk menghasilkan laporan.

Melalui rancangan tersebut, sistem diharapkan membantu Swalayan Hari Hari mengelola proses operasional secara lebih terstruktur, mempermudah pemantauan persediaan, mendukung pelayanan pelanggan, dan menyediakan informasi bagi manajemen.

### 3.4 Saran

1. Proses pembelian, penerimaan barang, penjualan, dan pembaruan stok perlu diuji secara menyeluruh untuk mencegah perbedaan jumlah persediaan.
2. Ketentuan member dan promosi perlu ditetapkan secara jelas agar penerapan diskon berjalan sesuai kebijakan perusahaan.
3. Perancangan UI/UX sebaiknya melibatkan calon pengguna seperti kasir, staf gudang, staf pembelian, admin, dan manajer.
4. Pengembangan selanjutnya dapat mempertimbangkan pencadangan database, keamanan akun, dan evaluasi berkala berdasarkan masukan pengguna.
