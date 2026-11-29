# Roadmap Implementasi Bertahap — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Rencana Implementasi Berdasarkan Dependensi Teknis & Bisnis  
> **Prinsip:** Kerjakan satu tahap per siklus dengan Git checkpoint dan pengujian terverifikasi; jangan mengubah seluruh modul sekaligus.

---

## Ringkasan Urutan Tahap

```
Phase 2 (Fondasi, Migrasi Aman, Auth & RBAC)
   └─> Phase 3 (Master Produk, Kategori Toko Utara, & Penyesuaian Stok)
          ├─> Phase 4 (POS, Penjualan, Pembayaran, Nota HTML, & Void Penjualan)
          ├─> Phase 5 (Modul Baru Permohonan Produk)
          └─> Phase 6 (Supplier, Pembelian, Persetujuan, Penerimaan, & Void Pembelian)
                 └─> Phase 7 (Laporan Operasional & Dashboard Pemilik)
                        └─> Phase 8 (Integrasi Penuh, Concurrency QA, & Regresi)
                               └─> Phase 9 (Finalisasi Dokumentasi & Deployment Checklist)
```

---

## Detail Tiap Tahap Implementasi

### Tahap 1 — Phase 2: Fondasi, Lingkungan, Skema Dasar, & Hak Akses
- **Tujuan:** Menyiapkan konfigurasi Toko Utara (IDR, environment testing, seeders), menerapkan migrasi non-destruktif (`BIGINT`, kolom audit/void, `UNIQUE` reference), memperbaiki seluruh celah otorisasi backend existing, serta membentuk role `Owner` dan `Employee`.
- **Modul / Area:** `User`, `Setting`, `Currency`, `People` (perbaikan bug permission & seed `"Pelanggan Umum"`), `database/migrations/`, `resources/views/layouts/menu.blade.php`.
- **Perkiraan File Berubah/Baru:**
  - `app/Helpers/helpers.php`, `config/toko_utara.php` (baru), `database/migrations/*` (migration aditif), `database/seeders/*`, `Modules/User/Database/Seeders/PermissionsTableSeeder.php`
  - `Modules/People/Http/Controllers/CustomersController.php`, `app/Http/Controllers/HomeController.php`, `resources/views/layouts/menu.blade.php`, `resources/views/home.blade.php`
- **Risiko:** Kegagalan `->change()` jika `doctrine/dbal` belum terpasang; duplikasi `reference` lama jika ada sebelum indeks `UNIQUE` dipasang; tidak adanya `php` di `PATH` sandbox saat verifikasi.
- **Kriteria Selesai:** Role `Owner` dan `Employee` aktif; modul luar scope tersembunyi & terkunci di backend; seluruh migration baru berjalan bersih tanpa kehilangan data.
- **Pengujian Wajib Lolos:** `AUT-01..04`, `RBAC-01..07`, `PRD-04`.

### Tahap 2 — Phase 3: Manajemen Produk, Kategori, & Penyesuaian Stok
- **Tujuan:** Mengadaptasi master produk dan kategori untuk Toko Utara (Perlengkapan Mandi, Pakaian, Parfum, Kebutuhan Harian), mendukung varian/ukuran sebagai SKU terpisah, mengganti `$guarded = []` ke `$fillable`, membatasi perubahan harga sesuai izin, dan mengamankan `Adjustment`.
- **Modul / Area:** `Product`, `Adjustment`.
- **Perkiraan File Berubah:**
  - `Modules/Product/Entities/Product.php`, `ProductController.php`, `CategoriesController.php`, `StoreProductRequest.php`, `UpdateProductRequest.php`, views `products/{create,edit}.blade.php`
  - `Modules/Adjustment/Http/Controllers/AdjustmentController.php`, `Entities/Adjustment.php`
- **Risiko:** Input harga `jquery-mask-money` dengan IDR 0 desimal tidak sinkron dengan validasi backend atau perkalian `* 100`.
- **Kriteria Selesai:** Produk baru (termasuk stok `0` dan nominal IDR besar) berhasil dibuat; perubahan harga oleh non-`Owner` ditolak; adjustment `sub` tidak bisa menembus stok negatif; adjustment lama tidak bisa dihapus fisik.
- **Pengujian Wajib Lolos:** `PRD-01..03`, `ADJ-01`, `RBAC-03`.

### Tahap 3 — Phase 4: Penjualan, POS, Pembayaran, Nota Browser, & Void Penjualan
- **Tujuan:** Menjamin keamanan dan konsistensi transaksi POS/Penjualan (`lockForUpdate()`, cek stok server-side, rekalkulasi total server-side, default `"Pelanggan Umum"`, pencegahan overpayment negatif), memperbaiki bug edit cart, menyediakan cetak nota Blade/HTML tanpa wajib `wkhtmltopdf`, dan mengimplementasikan mekanisme `Void/Cancel` penjualan.
- **Modul / Area:** `Sale`, `app/Livewire/Pos/*`, `app/Livewire/ProductCart.php`, `app/Livewire/SearchProduct.php`.
- **Perkiraan File Berubah/Baru:**
  - `Modules/Sale/Http/Controllers/{PosController,SaleController,SalePaymentsController}.php`, `Modules/Sale/Routes/web.php`
  - `Modules/Sale/Actions/VoidSaleAction.php` (baru), `Modules/Sale/Http/Requests/*`, `Modules/Sale/Entities/*`
  - `Modules/Sale/Resources/views/{print-pos,show,create,partials/actions}.blade.php`, `resources/views/livewire/pos/*`, `app/Livewire/ProductCart.php`
- **Risiko:** Regresi pada `Livewire` cart state atau mismatch pembulatan diskon/pajak antara `Cart::total()` dan rekalkulasi server-side.
- **Kriteria Selesai:** Tidak mungkin terjadi overselling maupun manipulasi total dari client; nota cetak HTML berfungsi baik; penjualan `Completed` tidak bisa dihapus fisik dan hanya bisa di-`Void` oleh `Owner`.
- **Pengujian Wajib Lolos:** `POS-01..06`, `CON-01`, `PAY-01..03`, `VOID-01..03`.

### Tahap 4 — Phase 5: Modul Baru Permohonan Produk (`ProductRequest`)
- **Tujuan:** Membangun modul `Modules/ProductRequest` secara mandiri untuk mencatat permohonan atas nama Pemohon, review (`Approved`/`Rejected`) oleh Pemilik, dan pemenuhan (`Fulfilled`) oleh Karyawan/Pemilik.
- **Modul / Area:** `Modules/ProductRequest` (baru), `modules_statuses.json`, `resources/views/layouts/menu.blade.php`.
- **Perkiraan File Baru:** Struktur penuh `Modules/ProductRequest/*` + migration `product_requests` + `ProductRequestsDataTable` + views + tests.
- **Risiko:** Transisi status melompat (mis. `Pending` langsung `Fulfilled`) atau inkonsistensi otorisasi antara `Karyawan` dan `Pemilik`.
- **Kriteria Selesai:** Alur `Pending` -> `Approved`/`Rejected` -> `Fulfilled` berjalan penuh dengan validasi transisi, audit aktor, dan zero coupling ke PO/Product otomatis.
- **Pengujian Wajib Lolos:** `REQ-01..05`.

### Tahap 5 — Phase 6: Pembelian Stok & Manajemen Supplier
- **Tujuan:** Menyelaraskan `Purchase` dan `Supplier` dengan alur pengajuan (`Pending`) -> persetujuan Pemilik (`Approved`) -> penerimaan barang (`Completed`, tambah stok 1x secara idempoten) -> pembayaran supplier -> `Void/Cancel` pembelian dengan cek stok aman.
- **Modul / Area:** `Purchase`, `People` (`Supplier`).
- **Perkiraan File Berubah/Baru:**
  - `Modules/Purchase/Http/Controllers/{PurchaseController,PurchasePaymentsController}.php`, `Modules/Purchase/Http/Requests/{StorePurchaseRequest,UpdatePurchaseRequest}.php`, `Modules/Purchase/Routes/web.php`, `Modules/Purchase/Entities/*`, views & actions (`CompletePurchaseAction`, `VoidPurchaseAction`)
  - `Modules/People/Http/Controllers/SuppliersController.php`
- **Risiko:** Penambahan stok ganda saat retry/submit ulang; pengubahan item setelah `Approved`; pembatalan pembelian `Completed` saat stok sudah terpakai.
- **Kriteria Selesai:** Stok hanya bertambah tepat satu kali saat `Completed`; pengajuan baru dan persetujuan terpisah tegas antara `Employee` dan `Owner`; void pembelian tervalidasi stok aman.
- **Pengujian Wajib Lolos:** `PUR-01..05`, `VOID-01`, `VOID-04..05`, `PAY-02..03`.

### Tahap 6 — Phase 7: Laporan Operasional & Dashboard Pemilik
- **Tujuan:** Memperbaiki laporan existing (`SalesReport`, `PurchasesReport`, `ProfitLossReport`, `PaymentsReport`), menambahkan **Laporan Stok/Persediaan** dan **Laporan Permohonan Produk**, menyempurnakan Dashboard Pemilik di `HomeController`, serta mengunci seluruh laporan agar hanya dapat diakses `Owner`.
- **Modul / Area:** `Reports`, `app/Http/Controllers/HomeController.php`, `app/Livewire/Reports/*`.
- **Perkiraan File Berubah/Baru:**
  - `Modules/Reports/Http/Controllers/ReportsController.php`, `Routes/web.php`, views baru `inventory/` & `product-requests/`
  - `app/Livewire/Reports/{SalesReport,PurchasesReport,ProfitLossReport,PaymentsReport,InventoryReport,ProductRequestsReport}.php` & views
  - `app/Http/Controllers/HomeController.php`, `resources/views/home.blade.php`
- **Risiko:** Transaksi `Cancelled` atau pembayaran `Void` ikut terhitung dalam omzet/laba; query lambat bila tidak memakai agregasi efisien / eager loading.
- **Kriteria Selesai:** Keempat laporan utama (Penjualan, Pembelian, Persediaan, Permohonan) akurat, mendukung filter tanggal yang sama (`before_or_equal`), mengecualikan data `Void/Cancelled`, dan terkunci untuk `Owner`.
- **Pengujian Wajib Lolos:** `RPT-01..03`, `RBAC-01..02`.

### Tahap 7 — Phase 8: Integrasi Menyeluruh & Quality Assurance
- **Tujuan:** Menjalankan seluruh test suite PHPUnit (Unit + Feature + Concurrency), menguji alur end-to-end terintegrasi (Permohonan -> Pembelian -> Penjualan -> Void -> Laporan), memverifikasi keamanan dan regresi, serta menonaktifkan stub kosong `SaleReturn`.
- **Kriteria Selesai:** Seluruh test suite lulus tanpa skip/relaksasi assertion; tidak ada isu Critical/High terbuka; seluruh temuan terdokumentasi di `docs/testing/test-results.md`.

### Tahap 8 — Phase 9: Finalisasi Dokumentasi & Deployment
- **Tujuan:** Memperbarui seluruh dokumentasi aktual (`installation-guide.md`, `configuration-guide.md`, `user-guide.md`, `implementation-log.md`, `known-issues.md`, `migration-log.md`) agar mencerminkan implementasi final yang terverifikasi siap deploy.
