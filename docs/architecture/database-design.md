# Rancangan Database (Data Dictionary) — Toko Utara

> **Dokumen:** Phase 1 — Rancangan Skema & Kamus Data  
> **Basis Repository:** `triangle-pos-main` (MySQL InnoDB)  
> **Prinsip:** Memanfaatkan skema existing semaksimal mungkin; seluruh perubahan bersifat aditif atau pelebaran tipe non-destruktif; tidak membuat tabel/kolom tanpa dasar kebutuhan bisnis.

---

## 1. Pemetaan Data Store DFD ke Tabel Fisik

| Data Store DFD | Deskripsi Logis | Tabel Fisik di Sistem | Catatan |
| :--- | :--- | :--- | :--- |
| **D1: Data Barang** | Master barang, kategori, satuan, harga, stok, serta penyesuaian stok | `categories`, `products`, `units`, `media`, `adjustments`, `adjusted_products` | Varian/ukuran dicatat sebagai SKU tersendiri di `products` (tanpa tabel `product_variants`). |
| **D2: Transaksi** | Transaksi penjualan eceran, detail item terjual, pembayaran, dan customer | `sales`, `sale_details`, `sale_payments`, `customers` | `customers` menyimpan minimal 1 record default `"Pelanggan Umum"`. |
| **D3: Permohonan** | Permohonan penyediaan produk dari pemohon beserta status tindak lanjut | `product_requests` **(Tabel Baru)** | Berdiri sebagai modul `ProductRequest` tanpa auto-generate PO/Produk. |
| **D4: Pembelian** | Pembelian stok ke supplier, detail item dibeli, pembayaran ke supplier, dan data supplier | `purchases`, `purchase_details`, `purchase_payments`, `suppliers` | Mendukung alur `Pending`/`Ordered` -> `Approved` -> `Completed` -> `Cancelled`. |
| *(Pendukung Sistem)* | Autentikasi, otorisasi RBAC, pengaturan toko & mata uang | `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `settings`, `currencies` | Menggunakan struktur bawaan Laravel, Spatie Permission, dan modul `Setting`/`Currency`. |

---

## 2. Catatan Standar Tipe Data & Konvensi

- **Primary Key:** `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`).
- **Nominal Uang:** Direkomendasikan `BIGINT` (`bigInteger`) dengan kontrak penyimpanan `* 100` (pelebaran dari `INT` existing untuk mencegah batas overflow Rp 21,47 juta sambil menjaga kompatibilitas model/modul existing).
- **Timestamps:** `created_at` dan `updated_at` (`$table->timestamps()`).
- **Penjelasan Notasi Status:** Kolom baru atau perubahan skema dibanding Triangle POS bawaan ditandai secara eksplisit dengan label **`[BARU]`** atau **`[DIUBAH]`**.

---

## 3. Kamus Data Per Tabel

### 3.1 `users` (Existing)
**Alasan Keberadaan:** Menyimpan akun pengguna terautentikasi (`Pemilik` dan `Karyawan`) untuk login dan jejak aktor operasional.

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID unik pengguna |
| `name` | `VARCHAR(255)` | - | No | Nama lengkap pengguna |
| `email` | `VARCHAR(255)` | UNIQUE | No | Email login |
| `email_verified_at` | `TIMESTAMP` | - | Yes | Waktu verifikasi email |
| `password` | `VARCHAR(255)` | - | No | Hash kata sandi (bcrypt) |
| `is_active` | `TINYINT(1)` | - | No | Status aktif akun (`1` = aktif, `0` = nonaktif) |
| `remember_token` | `VARCHAR(100)` | - | Yes | Token "remember me" |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

**Relasi:** Polymorphic ke `model_has_roles` dan `model_has_permissions` (Spatie Permission); direferensikan oleh `product_requests`, `sales` (created/cancelled), `purchases` (created/approved/completed/cancelled), dan `adjustments`.

---

### 3.2 `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (Existing — Spatie)
**Alasan Keberadaan:** Mengelola Role-Based Access Control (RBAC) dan granular permission pada backend sesuai FR-01 dan Keputusan Baseline #6.
- `roles`: `id` (PK), `name`, `guard_name`, `UNIQUE(name, guard_name)`, timestamps.
- `permissions`: `id` (PK), `name`, `guard_name`, `UNIQUE(name, guard_name)`, timestamps.
- `model_has_roles`: `role_id` (FK -> `roles.id` CASCADE), `model_type`, `model_id`; PK `(role_id, model_id, model_type)`; Index `(model_id, model_type)`.
- `model_has_permissions`: `permission_id` (FK -> `permissions.id` CASCADE), `model_type`, `model_id`; PK `(permission_id, model_id, model_type)`; Index `(model_id, model_type)`.
- `role_has_permissions`: `permission_id` (FK -> `permissions.id` CASCADE), `role_id` (FK -> `roles.id` CASCADE); PK `(permission_id, role_id)`.

---

### 3.3 `categories` (Existing)
**Alasan Keberadaan:** Mengelompokkan produk Toko Utara (Perlengkapan Mandi, Pakaian, Parfum, Kebutuhan Harian) sesuai PRD FR-02.

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID kategori |
| `category_code` | `VARCHAR(255)` | UNIQUE | No | Kode kategori (mis. `PMD`, `PKN`, `PRF`, `KBH`) |
| `category_name` | `VARCHAR(255)` | - | No | Nama kategori |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

**Relasi:** `categories (1) -> (N) products`.

---

### 3.4 `products` (Existing + Penyesuaian Terkontrol)
**Alasan Keberadaan:** Representasi utama **D1: Data Barang**. Setiap ukuran pakaian atau varian/merek parfum dicatat sebagai baris SKU tersendiri sesuai Keputusan Baseline #3.

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID SKU produk |
| `category_id` | `BIGINT UNSIGNED` | FK -> `categories.id` (RESTRICT), INDEX | No | Kategori produk |
| `product_name` | `VARCHAR(255)` | INDEX *(disarankan)* | No | Nama produk (dapat menyertakan varian/merek) |
| `product_code` | `VARCHAR(255)` | UNIQUE | Yes | Kode/SKU/barcode produk |
| `product_barcode_symbology` | `VARCHAR(255)` | - | Yes | Tipe barcode (mis. `C128`, `EAN13`) |
| `product_variant` **`[BARU - OPSIONAL]`** | `VARCHAR(100)` | - | Yes | Informasi ukuran/varian/merek singkat (mis. `"XL"`, `"100ml"`, `"Vanilla"`). *Status: direkomendasikan sebagai kolom opsional tunggal agar pencarian & tampilan nota lebih jelas tanpa tabel terpisah; lihat `open-decisions.md`.* |
| `product_quantity` | `INT` | - | No | Jumlah stok tersedia saat ini (wajib `>= 0` pada seluruh transaksi) |
| `product_cost` | `BIGINT` **`[DIUBAH]`** | - | No | Harga beli/pokok (`* 100`, dilebarkan dari `INT`) |
| `product_price` | `BIGINT` **`[DIUBAH]`** | - | No | Harga jual (`* 100`, dilebarkan dari `INT`) |
| `product_unit` | `VARCHAR(255)` | - | Yes | Satuan singkat (mis. `PCS`, `BTL`, `PACK`) |
| `product_stock_alert` | `INT` | - | No | Ambang batas stok minimum |
| `product_order_tax` | `INT` | - | Yes | Pajak produk (%) |
| `product_tax_type` | `TINYINT` | - | Yes | `1` Exclusive, `2` Inclusive |
| `product_note` | `TEXT` | - | Yes | Catatan produk |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

**Relasi:** `belongsTo(Category)`, `hasMany(SaleDetails)`, `hasMany(PurchaseDetail)`, `hasMany(AdjustedProduct)`, polymorphic `media`.

---

### 3.5 `customers` (Existing)
**Alasan Keberadaan:** Menyimpan data pembeli terdaftar maupun record default `"Pelanggan Umum"` untuk transaksi eceran POS (Baseline #4).

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID customer |
| `customer_name` | `VARCHAR(255)` | - | No | Nama customer (default seeder: `"Pelanggan Umum"`) |
| `customer_email` | `VARCHAR(255)` | - | No / *(opsional relaksasi validasi)* | Email customer |
| `customer_phone` | `VARCHAR(255)` | - | No | Nomor telepon |
| `city`, `country` | `VARCHAR(255)` | - | No | Kota & negara (diisi nilai default untuk Pelanggan Umum) |
| `address` | `TEXT` | - | No | Alamat |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.6 `sales` (Existing + Penambahan Kolom Audit & Void)
**Alasan Keberadaan:** Representasi header **D2: Transaksi** (penjualan ritel & POS).

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID penjualan |
| `date` | `DATE` | INDEX | No | Tanggal transaksi |
| `reference` | `VARCHAR(255)` | UNIQUE **`[DIUBAH]`** | No | Nomor referensi transaksi (mis. `SL-00001`) |
| `customer_id` | `BIGINT UNSIGNED` | FK -> `customers.id` (SET NULL), INDEX | Yes | Referensi customer |
| `customer_name` | `VARCHAR(255)` | - | No | Snapshot nama customer saat transaksi |
| `tax_percentage`, `discount_percentage` | `INT` | - | No | Persentase pajak & diskon global (default `0`) |
| `tax_amount`, `discount_amount`, `shipping_amount` | `BIGINT` **`[DIUBAH]`** | - | No | Nilai pajak, diskon, ongkir (`* 100`, default `0`) |
| `total_amount`, `paid_amount`, `due_amount` | `BIGINT` **`[DIUBAH]`** | - | No | Total tagihan, terbayar, sisa hutang (`* 100`) |
| `status` | `VARCHAR(255)` | INDEX | No | Status transaksi: `Pending`, `Completed`, `Cancelled` |
| `payment_status` | `VARCHAR(255)` | - | No | `Unpaid`, `Partial`, `Paid`, `Void` *(jika dibatalkan)* |
| `payment_method` | `VARCHAR(255)` | - | No | Metode pembayaran (`Cash`, `Bank Transfer`, dll.) |
| `note` | `TEXT` | - | Yes | Catatan transaksi |
| `created_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL), INDEX | Yes | Karyawan/Pemilik yang mencatat penjualan |
| `cancelled_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Aktor yang melakukan void/cancel |
| `cancelled_at` **`[BARU]`** | `TIMESTAMP` | - | Yes | Waktu pembatalan |
| `cancel_reason` **`[BARU]`** | `TEXT` | - | Yes | Alasan wajib saat void/cancel transaksi |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.7 `sale_details` (Existing + Pelebaran Tipe Uang)
**Alasan Keberadaan:** Menyimpan rincian item dan snapshot harga setiap penjualan sehingga perubahan harga master produk di kemudian hari tidak mengubah histori nota.

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID detail |
| `sale_id` | `BIGINT UNSIGNED` | FK -> `sales.id` (CASCADE), INDEX | No | Header penjualan |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (SET NULL), INDEX | Yes | Referensi produk |
| `product_name`, `product_code` | `VARCHAR(255)` | - | No | Snapshot nama & kode SKU |
| `quantity` | `INT` | - | No | Jumlah terjual (`>= 1`) |
| `price`, `unit_price`, `sub_total` | `BIGINT` **`[DIUBAH]`** | - | No | Harga jual, unit price, subtotal (`* 100`) |
| `product_discount_amount`, `product_tax_amount` | `BIGINT` **`[DIUBAH]`** | - | No | Diskon & pajak per item (`* 100`) |
| `product_discount_type` | `VARCHAR(255)` | - | No | `fixed` / `percentage` (default `fixed`) |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.8 `sale_payments` (Existing + Dukungan Void Pembayaran)
**Alasan Keberadaan:** Menyimpan riwayat pembayaran dan pelunasan atas suatu penjualan (mendukung pembayaran penuh maupun bertahap).

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID pembayaran |
| `sale_id` | `BIGINT UNSIGNED` | FK -> `sales.id` (CASCADE), INDEX | No | Penjualan terkait |
| `amount` | `BIGINT` **`[DIUBAH]`** | - | No | Nominal dibayar (`* 100`; nilai negatif pada entri pembalik atau ditandai `status = Void` — lihat Section Void di `business-process.md`) |
| `date` | `DATE` | INDEX | No | Tanggal pembayaran |
| `reference` | `VARCHAR(255)` | - | No | Referensi bukti pembayaran |
| `payment_method` | `VARCHAR(255)` | - | No | Metode bayar |
| `status` **`[BARU]`** | `VARCHAR(50)` | - | No | `Valid` (default) atau `Void` / `Reversal` untuk kejelasan audit pembayaran saat transaksi dibatalkan |
| `note` | `TEXT` | - | Yes | Catatan pembayaran / keterangan pembalikan |
| `created_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Aktor pencatat pembayaran |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.9 `suppliers` (Existing)
**Alasan Keberadaan:** Menyimpan data pemasok barang Toko Utara (aktor eksternal `Supplier` pada DFD).

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID supplier |
| `supplier_name` | `VARCHAR(255)` | - | No | Nama supplier |
| `supplier_email`, `supplier_phone` | `VARCHAR(255)` | - | No | Kontak supplier |
| `city`, `country` | `VARCHAR(255)` | - | No | Kota & negara |
| `address` | `TEXT` | - | No | Alamat supplier |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.10 `purchases` (Existing + Kolom Persetujuan, Penerimaan, dan Void)
**Alasan Keberadaan:** Representasi header **D4: Pembelian**, mencakup alur pengajuan Karyawan, persetujuan Pemilik, konfirmasi penerimaan barang (stok masuk), serta pembatalan teraudit.

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID pembelian |
| `date` | `DATE` | INDEX | No | Tanggal pembelian |
| `reference` | `VARCHAR(255)` | UNIQUE **`[DIUBAH]`** | No | Nomor referensi (mis. `PR-00001`) |
| `supplier_id` | `BIGINT UNSIGNED` | FK -> `suppliers.id` (SET NULL), INDEX | Yes | Supplier terkait |
| `supplier_name` | `VARCHAR(255)` | - | No | Snapshot nama supplier |
| `tax_percentage`, `discount_percentage` | `INT` | - | No | Persentase pajak & diskon (default `0`) |
| `tax_amount`, `discount_amount`, `shipping_amount` | `BIGINT` **`[DIUBAH]`** | - | No | Pajak, diskon, ongkir (`* 100`, default `0`) |
| `total_amount`, `paid_amount`, `due_amount` | `BIGINT` **`[DIUBAH]`** | - | No | Total tagihan, terbayar, sisa hutang (`* 100`) |
| `status` | `VARCHAR(255)` | INDEX | No | `Pending` (diajukan), `Approved` (disetujui Pemilik / dipesan ke supplier), `Completed` (barang & faktur diterima -> stok bertambah), `Cancelled` (batal/ditolak) |
| `payment_status` | `VARCHAR(255)` | - | No | `Unpaid`, `Partial`, `Paid`, `Void` |
| `payment_method` | `VARCHAR(255)` | - | No | Metode bayar |
| `note` | `TEXT` | - | Yes | Catatan pembelian / nomor faktur supplier |
| `created_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Aktor pembuat pengajuan pembelian |
| `approved_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Pemilik yang menyetujui pembelian |
| `approved_at` **`[BARU]`** | `TIMESTAMP` | - | Yes | Waktu persetujuan |
| `completed_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Aktor yang mengonfirmasi barang diterima (`Completed`) |
| `completed_at` **`[BARU]`** | `TIMESTAMP` | - | Yes | Waktu penerimaan barang & penambahan stok *(sekaligus penanda idempoten mencegah stok bertambah dua kali)* |
| `cancelled_by` **`[BARU]`** | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Aktor pembatal |
| `cancelled_at` **`[BARU]`** | `TIMESTAMP` | - | Yes | Waktu pembatalan |
| `cancel_reason` **`[BARU]`** | `TEXT` | - | Yes | Alasan pembatalan |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.11 `purchase_details` (Existing + Pelebaran Tipe Uang)
**Alasan Keberadaan:** Menyimpan detail barang, kuantitas, dan harga beli per item pada transaksi pembelian. Struktur kolom identik dengan `sale_details` dengan FK `purchase_id -> purchases.id` (`CASCADE`) dan `product_id -> products.id` (`SET NULL`), seluruh kolom moneter dilebarkan ke `BIGINT`.

---

### 3.12 `purchase_payments` (Existing + Dukungan Void Pembayaran)
**Alasan Keberadaan:** Menyimpan riwayat pembayaran ke supplier. Struktur kolom identik dengan `sale_payments` dengan FK `purchase_id -> purchases.id` (`CASCADE`), kolom `amount` dilebarkan ke `BIGINT`, serta penambahan `status` (`Valid`/`Void`/`Reversal`), `created_by`.

---

### 3.13 `product_requests` **`[TABEL BARU]`**
**Alasan Keberadaan:** Representasi fisik **D3: Permohonan** pada DFD Level 1 dan PRD FR-04. Mendukung pencatatan oleh Karyawan atas nama Pemohon (Baseline #1) serta alur status `Pending` -> `Approved` / `Rejected` -> `Fulfilled` (Baseline #2).

| Kolom | Tipe Data | Key / Constraint | Null | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | No | ID permohonan |
| `reference` | `VARCHAR(50)` | UNIQUE | No | Kode permohonan (mis. `REQ-00001`) |
| `request_date` | `DATE` | INDEX | No | Tanggal pengajuan permohonan |
| `requester_name` | `VARCHAR(255)` | - | No | Nama Pemohon (diinput Karyawan) |
| `requester_contact` | `VARCHAR(100)` | - | Yes | No. HP / kontak Pemohon (opsional untuk info tindak lanjut) |
| `category_id` | `BIGINT UNSIGNED` | FK -> `categories.id` (SET NULL), INDEX | Yes | Kategori perkiraan produk (opsional jika kategori baru) |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (SET NULL), INDEX | Yes | Referensi produk existing jika permohonan berupa restok/varian produk yang sudah ada |
| `requested_product_name` | `VARCHAR(255)` | - | No | Nama produk yang diminta |
| `requested_variant` | `VARCHAR(255)` | - | Yes | Ukuran pakaian, merek parfum, atau spesifikasi varian |
| `requested_quantity` | `INT` | - | No | Jumlah yang diminta (`>= 1`) |
| `notes` | `TEXT` | - | Yes | Catatan tambahan Pemohon/Karyawan |
| `status` | `VARCHAR(30)` | INDEX | No | `Pending` (awal), `Approved`, `Rejected`, `Fulfilled` |
| `recorded_by` | `BIGINT UNSIGNED` | FK -> `users.id` (RESTRICT), INDEX | No | Karyawan/Pemilik yang mencatat permohonan |
| `reviewed_by` | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Pemilik yang menyetujui/menolak |
| `reviewed_at` | `TIMESTAMP` | - | Yes | Waktu persetujuan/penolakan |
| `review_note` | `TEXT` | - | Yes | Catatan keputusan Pemilik |
| `fulfilled_by` | `BIGINT UNSIGNED` | FK -> `users.id` (SET NULL) | Yes | Karyawan/Pemilik yang mencatat pemenuhan |
| `fulfilled_at` | `TIMESTAMP` | - | Yes | Waktu pemenuhan |
| `fulfillment_note` | `TEXT` | - | Yes | Catatan pemenuhan (tidak terhubung otomatis ke PO/Product) |
| `created_at`, `updated_at` | `TIMESTAMP` | - | Yes | Jejak waktu |

---

### 3.14 `adjustments` & `adjusted_products` (Existing — Dipertahankan untuk Koreksi Stok Resmi)
**Alasan Keberadaan:** Tetap dipertahankan untuk mencatat koreksi stok manual (mis. stok opname, barang rusak/hilang) agar setiap perubahan manual stok `products.product_quantity` memiliki dokumen referensi (`ADJ-xxxxx`), tanggal, dan catatan, bukan diedit diam-diam di form produk.

- `adjustments`: `id` (PK), `date` (`DATE`), `reference` (`VARCHAR(255)`, disarankan `UNIQUE`), `note` (`TEXT`, nullable), `created_by` **`[BARU]`** (FK -> `users.id` SET NULL), timestamps.
- `adjusted_products`: `id` (PK), `adjustment_id` (FK -> `adjustments.id` CASCADE), `product_id` (FK -> `products.id` RESTRICT **`[DIUBAH]`** — disarankan tambah FK agar integritas terjaga; saat ini di migration existing belum ada FK untuk `product_id`), `quantity` (`INT`), `type` (`VARCHAR(255)`: `add` / `sub`), timestamps.

---

### 3.15 `currencies`, `settings`, `units`, `media` (Existing — Konfigurasi & Aset)
- `currencies`: `id` (PK), `currency_name`, `code`, `symbol`, `thousand_separator`, `decimal_separator`, `exchange_rate`, timestamps. (Diseed untuk `IDR` / `Rp`, pemisah ribuan `.`, pemisah desimal `,`).
- `settings`: `id` (PK), `company_name`, `company_email`, `company_phone`, `site_logo`, `default_currency_id`, `default_currency_position`, `notification_email`, `footer_text`, `company_address`, timestamps.
- `units`: `id` (PK), `name`, `short_name`, `operator`, `operation_value`, timestamps.
- `media`: tabel bawaan `spatie/laravel-medialibrary` untuk foto produk & avatar user.
