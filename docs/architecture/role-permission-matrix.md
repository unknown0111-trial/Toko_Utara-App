# Matriks Role dan Permission — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Rancangan Hak Akses (RBAC)  
> **Teknologi:** `spatie/laravel-permission` (`^5.0`)  
> **Prinsip:** Seluruh otorisasi wajib ditegakkan di sisi backend (`FormRequest::authorize()`, `Gate::denies()`, middleware/Policy) dan tidak pernah hanya menyembunyikan tombol/menu di UI.

---

## 1. Peran Aplikasi (Application Roles)

| Role | Pemetaan Aktor DFD / PRD | Cakupan Tanggung Jawab |
| :--- | :--- | :--- |
| **`Super Admin`** *(Bawaan Sistem)* | Pemeliharaan / Administrator Teknis | Bypass global via `Gate::before` di `AuthServiceProvider.php`. Hanya untuk bootstrap/administrasi sistem darurat, bukan akun kasir harian. |
| **`Owner`** (`Pemilik`) | Pemilik Toko Utara | Kewenangan penuh operasional & manajemen Toko Utara: user & role, master produk & perubahan harga, persetujuan pembelian stok, pembatalan (`void`) transaksi selesai, seluruh laporan, dan pengaturan sistem. |
| **`Employee`** (`Karyawan / Kasir`) | Karyawan & Kasir Toko Utara | Menjalankan POS & penjualan, mencatat permohonan produk atas nama Pemohon dan menandai pemenuhan (`Fulfilled`), mengajukan permintaan pembelian stok (`Pending`) serta mencatat penerimaan jika diizinkan, melihat produk & kategori, mengelola supplier jika diizinkan. |
| *(Eksternal Non-Login)* | `Pembeli`, `Pemohon`, `Supplier` | Tidak memiliki akun login. Dilayani melalui Karyawan (`POS`, `Permohonan`, `Pembelian`). |

> **Catatan Role `Admin` Bawaan Triangle POS:** Role `Admin` bawaan di `PermissionsTableSeeder` tetap dapat dipertahankan atau dipetakan/digantikan dengan role `Owner` dan `Employee` pada seeder khusus Toko Utara tanpa menghapus kompatibilitas `Super Admin`.

---

## 2. Matriks Permission Lengkap (Pemilik vs. Karyawan)

Legenda:
- **Ya** = Diizinkan secara default pada baseline rancangan.
- **Terbatas / Opsional** = Memerlukan konfirmasi final dari pemilik proyek (`BELUM DIKONFIRMASI`).
- **Tidak** = Ditolak di backend (HTTP `403 Forbidden`).

| Domain / Modul | Permission (Spatie Name) | Aksi | `Owner` (Pemilik) | `Employee` (Karyawan) | Keterangan & Penegakan Backend |
| :--- | :--- | :--- | :---: | :---: | :--- |
| **Profil Pribadi** | `edit_own_profile` | Ubah profil & password sendiri | **Ya** | **Ya** | `ProfileController` |
| **Dashboard** | `show_total_stats` | Lihat ringkasan omzet/laba | **Ya** | **Tidak** | Wajib cek `Gate` di `HomeController::index()` (bukan hanya `@can` di view) |
| **Dashboard** | `show_month_overview`, `show_weekly_sales_purchases`, `show_monthly_cashflow` | Lihat grafik keuangan & kas | **Ya** | **Tidak** | Wajib cek `Gate` di `currentMonthChart()`, `salesPurchasesChart()`, `paymentChart()` |
| **User & Role** | `access_user_management` | Lihat, buat, ubah, hapus user & role | **Ya** | **Tidak** | `UsersController`, `RolesController` |
| **Pengaturan** | `access_settings`, `access_currencies`, `access_units` | Pengaturan toko, mata uang, satuan | **Ya** | **Tidak** | `SettingController`, `CurrencyController`, `UnitsController` |
| **Produk** | `access_products`, `show_products` | Melihat daftar & detail produk/stok | **Ya** | **Ya** | `ProductController::index()`, `show()` |
| **Produk** | `create_products` | Menambah produk baru | **Ya** | **Terbatas** *(BELUM DIKONFIRMASI)* | Jika Karyawan boleh tambah produk, pastikan perubahan harga beli/jual tetap diaudit atau dikunci |
| **Produk** | `edit_products` | Mengubah info produk (non-harga) | **Ya** | **Terbatas** *(BELUM DIKONFIRMASI)* | Perubahan harga beli/jual dipisahkan dengan izin `edit_product_prices` |
| **Harga Produk** | `edit_product_prices` **`[BARU]`** | Mengubah `product_cost` & `product_price` | **Ya** | **Tidak** | Baseline #6: perubahan harga dibatasi; di `UpdateProductRequest` & `ProductController::update()` tolak perubahan harga jika tidak punya izin ini |
| **Produk** | `delete_products` | Menghapus produk | **Ya** | **Tidak** | Ditolak jika produk memiliki relasi transaksi |
| **Kategori** | `access_product_categories` | Lihat kategori | **Ya** | **Ya** | Disarankan pisah `manage_product_categories` (`create/edit/delete`) untuk `Owner` |
| **Kategori** | `manage_product_categories` **`[BARU]`** | Tambah, ubah, hapus kategori | **Ya** | **Tidak** | Memisahkan read kategori (untuk filter POS) dari mutasi master kategori |
| **Barcode** | `print_barcodes` | Mencetak label barcode | **Ya** | **Ya** | `BarcodeController::printBarcode()` |
| **Customer** | `access_customers`, `show_customers`, `create_customers` | Lihat & tambah customer POS | **Ya** | **Ya** | Untuk `"Pelanggan Umum"` tidak boleh dihapus |
| **Customer** | `edit_customers`, `delete_customers` | Ubah & hapus customer | **Ya** | **Tidak** | Perbaiki bug `CustomersController::update()` (`update_customers` -> `edit_customers`) |
| **POS / Penjualan** | `create_pos_sales` | Membuka halaman POS & checkout | **Ya** | **Ya** | Wajib cek di `PosController::index()` & `StorePosSaleRequest::authorize()` |
| **Riwayat Penjualan** | `access_sales`, `show_sales` | Lihat daftar, detail, cetak nota penjualan | **Ya** | **Ya** | Wajib cek `show_sales` di route `/sales/pdf/{id}` & `/sales/pos/pdf/{id}` (atau halaman print HTML) |
| **Penjualan Reguler** | `create_sales` | Buat transaksi lewat form `sales/create` | **Ya** | **Tidak** / Opsional | Kasir harian memakai POS (`create_pos_sales`) |
| **Penjualan** | `edit_sales` | Ubah transaksi `Pending` saja | **Ya** | **Tidak** | Transaksi `Completed` / `Cancelled` tidak dapat diedit itemnya |
| **Penjualan** | `void_sales` **`[BARU]`** | Membatalkan (`Void/Cancel`) penjualan `Completed` | **Ya** | **Tidak** | Mengubah status ke `Cancelled`, wajib isi `cancel_reason`, membalik stok & pembayaran |
| **Penjualan** | `delete_sales` | Hapus fisik transaksi (`Pending`/draft saja) | **Ya** | **Tidak** | Controller wajib menolak `delete` jika status `Completed` atau sudah ada pembayaran |
| **Pembayaran Jual** | `access_sale_payments` | Lihat & catat pelunasan piutang penjualan | **Ya** | **Ya** | Catat pelunasan piutang diizinkan; hapus pembayaran dibatasi/diblokir untuk transaksi selesai |
| **Supplier** | `access_suppliers`, `show_suppliers` | Lihat data supplier | **Ya** | **Ya** | `SuppliersController::index()`, `show()` |
| **Supplier** | `create_suppliers`, `edit_suppliers`, `delete_suppliers` | Tambah, ubah, hapus supplier | **Ya** | **Tidak** | Pengelolaan master supplier dikendalikan Pemilik (konfirmasi bila Karyawan perlu tambah supplier) |
| **Pembelian** | `access_purchases`, `show_purchases` | Lihat daftar, detail, cetak PO/pembelian | **Ya** | **Ya** | Wajib cek `show_purchases` di route cetak/PDF pembelian |
| **Pembelian** | `create_purchases` | Mengajukan pesanan pembelian (`Pending`) | **Ya** | **Ya** | Perbaiki `StorePurchaseRequest::authorize()` dari `create_sales` -> `create_purchases` |
| **Pembelian** | `edit_purchases` | Mengubah pembelian berstatus `Pending` | **Ya** | **Ya** *(hanya `Pending`)* | Pembelian `Approved`/`Completed`/`Cancelled` terkunci dari edit bebas |
| **Pembelian** | `approve_purchases` **`[BARU]`** | Menyetujui pembelian (`Pending` -> `Approved`) | **Ya** | **Tidak** | Baseline #5: keputusan persetujuan pembelian berada di tangan Pemilik |
| **Pembelian** | `complete_purchases` **`[BARU]`** | Konfirmasi penerimaan barang & faktur (`Approved` -> `Completed`) | **Ya** | **Ya** *(jika menerima barang)* | Stok hanya bertambah pada aksi ini (idempoten via `completed_at`) |
| **Pembelian** | `void_purchases` **`[BARU]`** | Membatalkan pembelian (`Approved`/`Completed` -> `Cancelled`) | **Ya** | **Tidak** | Memvalidasi stok cukup jika membatalkan `Completed`, lalu membalik stok & pembayaran |
| **Pembelian** | `delete_purchases` | Hapus fisik (`Pending` saja) | **Ya** | **Tidak** | Dilarang menghapus `Approved`/`Completed` |
| **Pembayaran Beli** | `access_purchase_payments` | Lihat & catat pembayaran ke supplier | **Ya** | **Terbatas** *(BELUM DIKONFIRMASI)* | Dibatasi pada pembelian aktif (`Approved`/`Completed`) |
| **Permohonan Produk** | `access_product_requests`, `show_product_requests` **`[BARU]`** | Lihat daftar & detail permohonan | **Ya** | **Ya** | Modul baru `ProductRequest` |
| **Permohonan Produk** | `create_product_requests` **`[BARU]`** | Mencatat permohonan atas nama Pemohon | **Ya** | **Ya** | Baseline #1 & #2 (`Pending`) |
| **Permohonan Produk** | `review_product_requests` **`[BARU]`** | Menyetujui (`Approved`) atau menolak (`Rejected`) | **Ya** | **Tidak** | Baseline #2: hanya Pemilik |
| **Permohonan Produk** | `fulfill_product_requests` **`[BARU]`** | Menandai permohonan selesai dipenuhi (`Fulfilled`) | **Ya** | **Ya** | Baseline #2: Karyawan berwenang mencatat pemenuhan |
| **Penyesuaian Stok** | `access_adjustments`, `show_adjustments` | Lihat riwayat penyesuaian stok | **Ya** | **Ya** | `AdjustmentController` |
| **Penyesuaian Stok** | `create_adjustments` | Membuat penyesuaian stok (`add`/`sub`) | **Ya** | **Terbatas** *(BELUM DIKONFIRMASI)* | Direkomendasikan hanya `Owner` (atau diawasi ketat) karena langsung mengubah stok tanpa transaksi jual/beli |
| **Penyesuaian Stok** | `edit_adjustments`, `delete_adjustments` | Ubah/hapus penyesuaian stok | **Tidak** *(atau `Owner` hanya koreksi baru)* | **Tidak** | Disarankan tidak mengedit/menghapus penyesuaian lama; koreksi dilakukan dengan adjustment baru |
| **Laporan** | `access_reports` | Akses Laporan Penjualan, Pembelian, Stok, Permohonan, Profit/Loss, Payments | **Ya** | **Tidak** | PRD FR-06 & DFD P5: laporan untuk Pemilik (`ReportsController` + Livewire `Reports/*`) |
| **Modul Luar Scope** | `access_expenses`, `access_quotations`, `access_sale_returns`, `access_purchase_returns`, dll. | Modul di luar PRD/DFD | **Tidak** *(disembunyikan/nonaktif)* | **Tidak** | Tidak diberikan ke role operasional Toko Utara sehingga terblokir di backend dan tersembunyi di menu |
