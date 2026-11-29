# Strategi Integrasi dan Migrasi — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Strategi Integrasi Kode & Migrasi Database Aman  
> **Prinsip Utama:** Zero data loss, non-destructive migrations, kompatibilitas mundur terhadap skema Triangle POS yang ada, serta pelestarian modul existing.

---

## 1. Inventaris Modul Bawaan

### 1.1 Modul Bawaan yang Tetap Digunakan & Disesuaikan
1. `Modules/User` (`UsersController`, `RolesController`, `ProfileController`, `PermissionsTableSeeder`)
2. `Modules/Product` (`ProductController`, `CategoriesController`, `BarcodeController`, `Product`, `Category`)
3. `Modules/Sale` (`PosController`, `SaleController`, `SalePaymentsController`, `Sale`, `SaleDetails`, `SalePayment`)
4. `Modules/Purchase` (`PurchaseController`, `PurchasePaymentsController`, `Purchase`, `PurchaseDetail`, `PurchasePayment`)
5. `Modules/People` (`CustomersController`, `SuppliersController`, `Customer`, `Supplier`)
6. `Modules/Adjustment` (`AdjustmentController`, `Adjustment`, `AdjustedProduct`)
7. `Modules/Reports` (`ReportsController`, plus Livewire `app/Livewire/Reports/*`)
8. `Modules/Setting`, `Modules/Currency`, `Modules/Upload` (pengaturan toko, IDR, satuan, unggah foto)

### 1.2 Modul di Luar Scope yang Dibatasi (Tidak Dihapus)
1. `Modules/Expense`
2. `Modules/Quotation`
3. `Modules/SalesReturn`
4. `Modules/PurchasesReturn`
- **Cara Pembatasan:** Kode, tabel, dan route tidak dihapus. Hak akses (`access_expenses`, `access_quotations`, `access_sale_returns`, `access_purchase_returns`, dan izin turunannya) tidak diberikan pada role `Owner` dan `Employee` Toko Utara, dan/atau dikendalikan lewat config fitur (`config/toko_utara.php`) sehingga menu di `resources/views/layouts/menu.blade.php` tersembunyi dan endpoint mengembalikan `403` atau `404` bila dinonaktifkan.

### 1.3 Artefak Duplikat Kosong
- `Modules/SaleReturn` terdeteksi sebagai direktori kosong (tidak memiliki controller, entity, migration, maupun route) yang tercatat `true` di `modules_statuses.json` di samping `Modules/SalesReturn`. Pada Phase 2/8, entri `"SaleReturn"` pada `modules_statuses.json` direkomendasikan diubah ke `false` setelah verifikasi ulang bahwa tidak ada class yang mereferensikan namespace `Modules\SaleReturn`.

---

## 2. Pemetaan File Existing yang Diperkirakan Berubah vs. File Baru

### 2.1 File Existing yang Perlu Diubah (Berdasarkan Audit Phase 0)
- **Konfigurasi & Seeder Dasar:**
  - `database/seeders/DatabaseSeeder.php`, `database/seeders/SuperUserSeeder.php` (atau seeder khusus Toko Utara)
  - `Modules/User/Database/Seeders/PermissionsTableSeeder.php`
  - `Modules/Currency/Database/Seeders/CurrencyDatabaseSeeder.php` (IDR / `Rp`)
  - `Modules/Setting/Database/Seeders/SettingDatabaseSeeder.php` (identitas Toko Utara)
  - `Modules/Product/Database/Seeders/ProductDatabaseSeeder.php` (kategori: Perlengkapan Mandi, Pakaian, Parfum, Kebutuhan Harian; unit: PCS, BTL, PACK, dll.)
  - `app/Helpers/helpers.php` (`format_currency()` untuk IDR 0 desimal / configurable decimals)
- **Autentikasi, RBAC, Layout, & Dashboard:**
  - `resources/views/layouts/menu.blade.php` (perbaikan bug `@can('create_purchase')`, `@can('create_adjustments')` pada Quotation, `@can('a|b')`, serta penambahan menu Permohonan Produk & Laporan Stok/Permohonan)
  - `resources/views/home.blade.php` (perbaikan `@can('a|b')`, penyesuaian widget Toko Utara)
  - `app/Http/Controllers/HomeController.php` (penegakan `Gate` backend, perbaikan N+1 eager loading `saleDetails.product`, pengecualian transaksi `Cancelled` / payment `Void`)
- **Modul Produk & People:**
  - `Modules/Product/Entities/Product.php` (penggantian `$guarded = []` ke `$fillable`, opsi `product_variant`)
  - `Modules/Product/Http/Controllers/ProductController.php` & `CategoriesController.php` (proteksi perubahan harga & hapus produk berelasi)
  - `Modules/Product/Http/Requests/StoreProductRequest.php` & `UpdateProductRequest.php` (stok awal boleh `0` atau `>= 0` sesuai konfirmasi, batas aman angka sebelum `* 100`, izin `edit_product_prices`)
  - `Modules/Product/Resources/views/products/create.blade.php` & `edit.blade.php` (konfigurasi `maskMoney` IDR 0 desimal, field varian opsional)
  - `Modules/People/Http/Controllers/CustomersController.php` (perbaikan `update_customers` -> `edit_customers`, proteksi `"Pelanggan Umum"`)
- **Modul Penjualan & POS:**
  - `Modules/Sale/Routes/web.php` (penegakan izin `show_sales` pada route cetak/PDF, route aksi `void`, serta route cetak HTML Blade)
  - `Modules/Sale/Http/Controllers/PosController.php` (cek `create_pos_sales` di `index()`, `lockForUpdate()`, cek stok, rekalkulasi server-side, pembatasan overpayment)
  - `Modules/Sale/Http/Controllers/SaleController.php` (sama + penolakan `destroy()` untuk `Completed` + alur `void()`)
  - `Modules/Sale/Http/Controllers/SalePaymentsController.php` (`lockForUpdate()`, cegah bayar ke transaksi `Cancelled` atau melebihi `due_amount`, rekalkulasi pada void/hapus payment)
  - `Modules/Sale/Entities/Sale.php`, `SaleDetails.php`, `SalePayment.php` (`$fillable`, relasi `creator`/`canceller`, scope aktif/valid, generator reference aman)
  - `Modules/Sale/Resources/views/print-pos.blade.php`, `show.blade.php`, `partials/actions.blade.php`, `create.blade.php`, `resources/views/livewire/pos/*`, `app/Livewire/Pos/Checkout.php`, `app/Livewire/ProductCart.php` (default `"Pelanggan Umum"`, perbaikan bug array di `ProductCart::mount()`, perbaikan tombol `print` berbasis browser HTML, perbaikan null-safe `$saleDetail->product_name`)
- **Modul Pembelian & Penyesuaian Stok:**
  - `Modules/Purchase/Http/Requests/StorePurchaseRequest.php` (perbaikan `create_sales` -> `create_purchases`) & `UpdatePurchaseRequest.php` (validasi `paid_amount` terhadap total baru / penguncian item non-`Pending`)
  - `Modules/Purchase/Http/Controllers/PurchaseController.php` & `PurchasePaymentsController.php` & `Modules/Purchase/Routes/web.php` (alur `Pending` -> `Approved` -> `Completed` -> `Cancelled`, idempoten stok via `completed_at`, cek stok saat void `Completed`, proteksi route cetak)
  - `Modules/Purchase/Entities/Purchase.php`, `PurchaseDetail.php`, `PurchasePayment.php`
  - `Modules/Adjustment/Http/Controllers/AdjustmentController.php` & `Entities/Adjustment.php` (validasi stok tidak negatif saat `sub`, `lockForUpdate()`, larangan edit/hapus fisik adjustment historis)
- **Modul Laporan:**
  - `Modules/Reports/Http/Controllers/ReportsController.php` & `Routes/web.php`
  - `app/Livewire/Reports/SalesReport.php`, `PurchasesReport.php`, `ProfitLossReport.php`, `PaymentsReport.php` (perbaikan `before_or_equal:end_date`, perbaikan bug kuantitas & null-check `ProfitLossReport`, filter `status != 'Cancelled'` dan `payment.status == 'Valid'`)

### 2.2 File Baru yang Perlu Dibuat
- **Modul Baru `Modules/ProductRequest/`:**
  - `module.json`, `composer.json`, `Config/config.php`
  - `Providers/ProductRequestServiceProvider.php`, `Providers/RouteServiceProvider.php`
  - `Database/Migrations/*_create_product_requests_table.php`
  - `Entities/ProductRequest.php`
  - `DataTables/ProductRequestsDataTable.php`
  - `Http/Controllers/ProductRequestController.php`
  - `Http/Requests/StoreProductRequestRequest.php`, `ReviewProductRequestRequest.php`, `FulfillProductRequestRequest.php`
  - `Routes/web.php`
  - `Resources/views/{index,create,show,partials/actions,partials/status}.blade.php`
  - `Tests/Feature/*`
- **Aksi Domain Terfokus (hanya untuk logika kompleks/berulang):**
  - `Modules/Sale/Actions/VoidSaleAction.php` (opsional / atau method terstruktur yang digunakan bersama bila diperlukan)
  - `Modules/Purchase/Actions/CompletePurchaseAction.php` & `VoidPurchaseAction.php`
- **Laporan Tambahan dalam `Modules/Reports` (Sesuai PRD FR-06 & DFD P5):**
  - `app/Livewire/Reports/InventoryReport.php` + view `resources/views/livewire/reports/inventory-report.blade.php` + `Modules/Reports/Resources/views/inventory/index.blade.php`
  - `app/Livewire/Reports/ProductRequestsReport.php` + view `resources/views/livewire/reports/product-requests-report.blade.php` + `Modules/Reports/Resources/views/product-requests/index.blade.php`
- **Migration Aditif & Non-Destruktif (di `database/migrations/` atau modul terkait):**
  - Migration pelebaran kolom moneter `INT -> BIGINT` (`sales`, `sale_details`, `sale_payments`, `purchases`, `purchase_details`, `purchase_payments`, `products`).
  - Migration penambahan kolom audit/void pada `sales`, `sale_payments`, `purchases`, `purchase_payments`, `adjustments` + FK `adjusted_products.product_id`.
  - Migration penambahan kolom opsional `product_variant` pada `products` (jika disetujui pada `open-decisions.md`).
  - Migration `UNIQUE` index pada `sales.reference` dan `purchases.reference` (dilakukan *setelah* cek tidak ada duplikasi referensi pada data existing).
- **Automated Tests (`tests/Feature/*`, `tests/Unit/*`):**
  - Lihat rincian pada `docs/testing/test-plan.md`.

---

## 3. Strategi Migrasi Database yang Aman (Non-Destruktif)

### Prinsip Eksekusi
1. **Dilarang `migrate:fresh` atau `drop` tabel existing pada lingkungan yang sudah memiliki data.** Seluruh perubahan skema pasca-baseline dilakukan lewat **file migration baru** (timestamp baru), bukan mengedit migration lama dari 2021.
2. **Kompatibilitas Data Lama (`Backfill` & Default Aman):**
   - Kolom baru audit (`created_by`, `approved_by`, `approved_at`, `completed_by`, `completed_at`, `cancelled_by`, `cancelled_at`, `cancel_reason`) dibuat **`nullable()`** agar baris transaksi lama tetap valid.
   - Kolom `status` pada `sale_payments` dan `purchase_payments` diberi **`default('Valid')`** agar seluruh pembayaran lama otomatis terbaca sah.
   - Untuk data `purchases` lama yang sudah berstatus `Completed` sebelum kolom `completed_at` ditambahkan: jalankan update backfill satu kali (`UPDATE purchases SET completed_at = updated_at WHERE status = 'Completed' AND completed_at IS NULL`) di dalam migration agar mekanisme anti-duplikasi stok tetap mengenali transaksi lama sebagai sudah selesai.
   - Pelebaran tipe `INT -> BIGINT` dilakukan menggunakan `$table->bigInteger(...)->change()` (memerlukan `doctrine/dbal` jika versi Laravel memerlukannya — cek kompatibilitas Laravel 10 pada persiapan Phase 2 — atau pernyataan SQL `ALTER TABLE ... MODIFY` yang diuji terlebih dahulu di database staging).
   - Penambahan `UNIQUE` index pada `sales.reference` dan `purchases.reference`: lakukan pengecekan pra-migrasi jika ada duplikat referensi pada data lama (karena `PosController` lama sempat mengirim `'PSL'` sebelum ditimpa oleh `Sale::boot()`).

### Risiko Kompatibilitas Data Lama
1. **Generasi Nomor Referensi (`SL-xxxxx`, `PR-xxxxx`, `REQ-xxxxx`):**
   - Di Triangle POS asli, `Sale::boot()` memakai `Sale::max('id') + 1`. Bila dua transaksi dibuat bersamaan, masih ada peluang bentrok jika tabel memiliki `UNIQUE` pada `reference` (atau `id` tidak berurutan akibat rollback). Solusi: gunakan generator referensi berbasis urutan aman atau retry/lock di dalam transaksi, bukan mengandalkan `max('id') + 1` tanpa pengaman.
2. **Data Produk Lama Tanpa Kategori Toko Utara / Mata Uang USD:**
   - Seeder bawaan `ProductDatabaseSeeder` membuat `CA_01 Random` dan `CurrencyDatabaseSeeder` membuat `USD`. Pada instalasi baru (`Toko Utara`), gunakan seeder Toko Utara untuk `IDR` (`Rp`), `"Pelanggan Umum"`, dan 4 kategori inti; pada database existing yang sudah terisi data, lakukan penyesuaian lewat pengaturan/migrasi data aman tanpa menghapus record yang berelasi.
3. **Dependensi `doctrine/dbal` untuk `change()` kolom di Laravel 10:**
   - Pada Laravel 10, memanggil `->change()` pada migration MySQL membutuhkan paket `doctrine/dbal` (atau raw SQL aman untuk MySQL). Ini wajib diverifikasi saat Phase 2 sebelum menulis migration `ALTER`.
