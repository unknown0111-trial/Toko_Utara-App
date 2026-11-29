# Arsitektur Sistem — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Analisis & Rancangan Arsitektur  
> **Basis Repository:** `triangle-pos-main` (Laravel 10, PHP 8.1+, Livewire 3, Bootstrap 4 / CoreUI 3, `nwidart/laravel-modules`, `spatie/laravel-permission`)  
> **Status:** Perencanaan Teknis (Menunggu Persetujuan Phase 1)

---

## 1. Evaluasi Arsitektur Triangle POS Saat Ini

### 1.1 Fakta Hasil Pemeriksaan Repository
Berdasarkan pemeriksaan terhadap `composer.json`, `package.json`, `config/modules.php`, `modules_statuses.json`, `routes/web.php`, dan direktori `Modules/`:
- **Gaya Arsitektur:** Modular Monolith berbasis `nwidart/laravel-modules` (`^10.0`) dengan activator file `modules_statuses.json`.
- **Pola Internal Modul:** Setiap modul mengikuti pola standar Laravel/nWidart yaitu:
  - `Routes/web.php` (seluruhnya dilindungi middleware `auth`),
  - `Http/Controllers/*` (mengelola request HTTP, `Gate::denies(...)`, dan `DB::transaction(...)`),
  - `Http/Requests/*` (`FormRequest` untuk validasi dan `authorize()`),
  - `Entities/*` (Eloquent Model),
  - `DataTables/*` (`yajra/laravel-datatables`),
  - `Database/Migrations/*` dan `Database/Seeders/*`,
  - `Resources/views/*` (Blade + Bootstrap 4 / CoreUI).
- **Komponen Interaktif:** Livewire 3 (`app/Livewire/*`) dipakai pada keranjang POS (`Pos\Checkout`, `Pos\ProductList`, `Pos\Filter`), keranjang transaksi umum (`ProductCart`, `SearchProduct`), tabel barcode/penyesuaian (`Barcode\ProductTable`, `Adjustment\ProductTable`), dan laporan (`Reports\*`), dengan state keranjang sementara disimpan melalui `anayarojo/shoppingcart` (`Gloudemans\Shoppingcart`).
- **Otorisasi:** `spatie/laravel-permission` (`^5.0`), dengan `Gate::before` di `app/Providers/AuthServiceProvider.php` yang memberikan bypass penuh kepada role `Super Admin`.

### 1.2 Kelebihan yang Dipertahankan
1. Pemisahan modul domain (`Product`, `Sale`, `Purchase`, `People`, `User`, `Reports`, `Adjustment`, `Setting`, `Currency`) sudah jelas dan saling terisolasi.
2. Livewire 3 + `shoppingcart` sudah menyediakan alur UI kasir POS yang responsif tanpa perlu menambah SPA framework baru.
3. Pola `FormRequest`, `DataTable`, dan `Gate` sudah familiar di seluruh repository sehingga mudah dirawat.

### 1.3 Kelemahan & Risiko pada Repository Asli (Fakta Pemeriksaan)
1. **Otorisasi Tidak Konsisten di Backend:**
   - `PosController::index()` tidak memiliki pengecekan `Gate::denies('create_pos_sales')`.
   - `Modules/Sale/Routes/web.php` (`/sales/pdf/{id}`, `/sales/pos/pdf/{id}`) dan `Modules/Purchase/Routes/web.php` (`/purchases/pdf/{id}`) hanya dilindungi middleware `auth` tanpa izin `show_sales` / `show_purchases`.
   - `StorePurchaseRequest::authorize()` salah memeriksa `create_sales` alih-alih `create_purchases`.
   - `CustomersController::update()` memeriksa `update_customers`, sedangkan `PermissionsTableSeeder` mendaftarkan `edit_customers`.
   - `HomeController` tidak memeriksa izin akses pada method controller maupun endpoint JSON chart (hanya menyembunyikan elemen di `home.blade.php`), serta `home.blade.php` dan `menu.blade.php` memakai sintaks `@can('a|b')` yang tidak valid untuk OR di Spatie Permission.
2. **Kelemahan Integritas Transaksi & Stok:**
   - `PosController::store()` dan `SaleController::store()` mengurangi `product_quantity` tanpa memvalidasi kecukupan stok di backend dan tanpa `lockForUpdate()`.
   - Nilai `total_amount` pada `PosController::store()` dan `SaleController::store()` diambil langsung dari `$request->total_amount`, bukan dihitung ulang dari harga produk di database/cart terverifikasi.
   - `SaleController::destroy()`, `PurchaseController::destroy()`, `AdjustmentController::destroy()`, `SalePaymentsController::destroy()`, dan `PurchasePaymentsController::destroy()` menghapus record secara fisik tanpa membalikkan dampak stok maupun memperbarui agregat pembayaran induk.
   - `ProductCart::mount()` saat mode edit membungkus stok ke dalam array (`[$cart_item->options->stock]`).
3. **Keterbatasan Penyimpanan Uang & Laporan:**
   - Seluruh kolom moneter memakai `integer` (32-bit signed `INT`, maks Rp 21.474.836,47 jika dikali 100).
   - `ProfitLossReport::calculateProfit()` tidak mengalikan `product_cost` dengan `quantity` dan tidak menjaga kondisi produk bernilai `null`.
   - `SalesReport` dan `PurchasesReport` memakai validasi `before:end_date` sehingga rentang satu hari yang sama ditolak.
4. **Ketergantungan PDF (`wkhtmltopdf`):**
   - `config/snappy.php` menunjuk path absolut Windows `C:\wkhtmltopdf\bin\wkhtmltopdf.exe`.

---

## 2. Pemetaan Modul Toko Utara

| Modul | Status | Keputusan Arsitektur | Alasan |
| :--- | :--- | :--- | :--- |
| `User` | **Dipertahankan & Disesuaikan** | Reuse autentikasi, manajemen user, role, dan permission. Tambah/sesuaikan seeder role `Pemilik` (`Owner`) dan `Karyawan` (`Employee`). | Memenuhi FR-01 dan menjaga kontrol akses berbasis Spatie Permission. |
| `Product` | **Dipertahankan & Disesuaikan** | Reuse `Product`, `Category`, `BarcodeController`. Tambah atribut opsional terjustifikasi (mis. ukuran/varian pada SKU jika diperlukan), perbaiki `min:0` stok, `$fillable`, serta pembatasan akses perubahan harga. | Memenuhi FR-02 dan baseline varian SKU tunggal di tabel `products`. |
| `Sale` | **Dipertahankan & Disesuaikan** | Reuse `PosController`, `SaleController`, `SalePaymentsController`, `Checkout`. Tambahkan validasi stok + `lockForUpdate()`, perhitungan ulang server-side, mekanisme `Void/Cancel`, dan nota cetak HTML/Blade. | Memenuhi FR-03 dan integritas stok/keuangan. |
| `Purchase` | **Dipertahankan & Disesuaikan** | Reuse `PurchaseController`, `PurchasePaymentsController`. Pisahkan alur pengajuan/persetujuan/penerimaan barang (`Pending` -> `Approved` -> `Completed`), perbaiki `StorePurchaseRequest`, cegah stok ganda, dan dukung `Void/Cancel`. | Memenuhi FR-05 dan baseline persetujuan Pemilik. |
| `People` | **Dipertahankan & Disesuaikan** | Reuse `Supplier` penuh; gunakan `Customer` dengan record default `"Pelanggan Umum"` untuk POS eceran; perbaiki `CustomersController::update()`. | Memenuhi kebutuhan supplier dan baseline customer default POS. |
| `Adjustment` | **Dipertahankan & Disesuaikan** | Reuse untuk penyesuaian stok resmi (stok opname/koreksi), tambahkan validasi stok non-negatif (`sub`), `lockForUpdate()`, dan larangan hapus fisik penyesuaian atau pembalikan terkontrol. | Mendukung kebutuhan pemeliharaan akurasi stok fisik. |
| `Reports` | **Dipertahankan & Diperluas** | Perbaiki `SalesReport`, `PurchasesReport`, `ProfitLossReport`; tambahkan **Laporan Stok/Persediaan** dan **Laporan Permohonan Produk**; kunci seluruh laporan ke role berwenang (`Pemilik`). | Memenuhi FR-06 dan DFD Proses 5 (`Buat Laporan`). |
| `ProductRequest` | **Modul Baru** | Tambah modul `Modules/ProductRequest` mengikuti struktur standar `nwidart/laravel-modules`. | Memenuhi FR-04 dan DFD Proses 3 (`Kelola Permohonan`). |
| `Currency`, `Setting`, `Upload` | **Dipertahankan & Dikonfigurasi** | Konfigurasi `IDR` (`Rp`, tanpa desimal pada tampilan) dan identitas Toko Utara; pertahankan `Upload` untuk gambar produk/avatar. | Infrastruktur dasar tampilan dan konfigurasi toko. |
| `Expense`, `Quotation`, `SalesReturn`, `PurchasesReturn` | **Di Luar Scope (Dibatasi)** | **Tidak dihapus** dari kode; disembunyikan dari menu dan diblokir lewat permission pada role `Pemilik` (opsional/nonaktif di role operasional) & `Karyawan`. | Mematuhi aturan dilarang menghapus modul existing sambil menjaga fokus ruang lingkup PRD/DFD. |
| `SaleReturn` | **Dinonaktifkan** | Direktori `Modules/SaleReturn` kosong (artefak duplikat dari `Modules/SalesReturn`); dinonaktifkan di `modules_statuses.json` pada fase integrasi setelah verifikasi tidak ada referensi aktif. | Menghindari kebingungan modul kosong saat pemeliharaan. |

---

## 3. Keputusan Pola Arsitektur (Anti-Overengineering)

1. **Tetap Menggunakan Pola Controller + FormRequest + Model + DataTable + Livewire:**
   - Untuk modul dengan alur CRUD dan alur status sederhana (`Product`, `Category`, `People`, `ProductRequest`), logika tetap berada di `Controller` + `FormRequest` + `Model`.
   - Tidak membuat folder `Services/` atau `Repositories/` seragam di semua modul karena akan menambah lapisan perantara tanpa manfaat nyata dan menyimpang dari gaya kode `triangle-pos-main`.
2. **Abstraksi Terfokus Hanya untuk Invarian Domain Kompleks / Dipakai Ulang:**
   - Logika yang harus konsisten di beberapa titik masuk — yaitu:
     1. Penguncian & mutasi stok atomik (`lockForUpdate()`, validasi stok mencukupi, pencegahan penambahan stok ganda pada `Purchase`),
     2. Perhitungan ulang total transaksi sisi server dari data produk/item tervalidasi,
     3. Proses pembatalan (`Void/Cancel`) beserta pembalikan stok & pembayaran —
     ditempatkan pada kelas domain/action terfokus (mis. `Modules/Sale/Actions/VoidSaleAction.php` atau trait/helper model & kelas aksi tunggal per operasi kritis) agar `PosController` dan `SaleController` tidak menduplikasi kode transaksi kritis.
3. **Otorisasi Berlapis di Backend:**
   - Setiap `FormRequest::authorize()` wajib memeriksa permission Spatie yang tepat.
   - Setiap route/controller `GET`, `DELETE`, aksi `approve`/`complete`/`void`, endpoint PDF/cetak, dan komponen Livewire wajib memverifikasi izin di server (`Gate::denies(...)` / middleware permission / `abort_if`), tidak pernah mengandalkan `@can` di Blade semata.
4. **Cetak Nota Berbasis Blade/HTML (`window.print()`):**
   - Sesuai baseline, halaman cetak nota POS dan faktur disediakan sebagai view Blade/HTML yang siap dicetak melalui browser tanpa ketergantungan biner `wkhtmltopdf`. Route cetak PDF Snappy yang ada dapat dipertahankan sebagai opsional atau diarahkan ke view cetak HTML agar tidak error 500 di lingkungan tanpa `wkhtmltopdf`.

---

## 4. Evaluasi & Rekomendasi Final Penyimpanan Nominal Uang (IDR)

### 4.1 Kontrak Eksisting vs. Kebutuhan IDR Tanpa Desimal
- **Fakta:** Seluruh tabel transaksi dan produk saat ini menyimpan angka sebagai `integer` dalam satuan `* 100`, sementara `Sale`, `Purchase`, `Product`, `SalePayment`, `PurchasePayment`, `HomeController`, dan `ProfitLossReport` seluruhnya mengandalkan konversi `/ 100` dan `* 100`. `Shoppingcart` (`config/cart.php`) beroperasi dalam satuan tampilan desimal `2`, dan `jquery-mask-money.js` membaca pemisah ribuan/desimal dari `settings()->currency`.
- **Risiko Utama Jika Tidak Diubah:** Tipe `integer` (signed 32-bit `INT`) maksimal menampung `2.147.483.647`, yang berarti dengan pengali `* 100`, nominal maksimum transaksi/pembelian hanyalah **Rp 21.474.836,47**. Untuk pembelian stok kulakan pakaian/parfum atau rekap bulanan, nilai ini sangat rawan overflow.

### 4.2 Rekomendasi Final Phase 1
**Rekomendasi:** Gunakan **pelebaran tipe kolom moneter dari `INT` ke `BIGINT` (`bigInteger`) dengan tetap mempertahankan kontrak penyimpanan `* 100`**, disertai penyesuaian tampilan IDR **0 angka desimal** pada layer presentasi (`format_currency()` dan konfigurasi input `jquery-mask-money`).

**Alasan Teknis:**
1. **Kompatibilitas Penuh:** Tidak merusak `Sale`, `SaleDetails`, `Purchase`, `PurchaseDetail`, `Product`, `SalePayment`, `PurchasePayment`, `HomeController`, `ProfitLossReport`, maupun modul luar scope (`Expense`, `Quotation`, `SalesReturn`, `PurchasesReturn`) yang semuanya memakai pembagi `/ 100`.
2. **Menghilangkan Risiko Overflow:** Kapasitas `BIGINT` (`9.223.372.036.854.775.807` / 100 ≈ Rp 92 kuadriliun) sepenuhnya aman untuk seluruh transaksi ritel maupun kulakan.
3. **Minim Risiko Regresi & Migrasi Aman:** Perubahan `INT` ke `BIGINT` adalah pelebaran tipe data yang non-destruktif terhadap data lama (nilai lama tetap valid tanpa perlu dikali/dibagi ulang).
4. **Perbaikan Konsistensi Wajib Selama Implementasi:**
   - Gunakan pembulatan eksplisit `round((float) $amount * 100)` saat menulis ke DB agar terhindar dari galat presisi floating point PHP.
   - Samakan `format_currency()` agar mendukung konfigurasi jumlah desimal mata uang (untuk `IDR`: `0` desimal, pemisah ribuan `.`, tanpa memaksa `,00`).
   - Sesuaikan inisialisasi `jquery-mask-money` di Blade (`precision: 0` untuk `IDR`) agar kasir memasukkan angka Rupiah bulat tanpa kebingungan dua digit sen.
   - Perbaiki `StoreProductRequest` dan `UpdateProductRequest` agar batas maksimum validasi disesuaikan dengan kapasitas yang aman sebelum `* 100`.

> **Catatan Konfirmasi:** Perubahan tipe `INT -> BIGINT` tetap menjaga data existing `* 100`. Namun opsi mengubah seluruh sistem menjadi integer Rupiah murni (tanpa `* 100`) tetap dicatat di `open-decisions.md` sebagai alternatif apabila pemilik proyek menghendaki refaktor penuh.

---

## 5. Penanganan Konflik PRD, DFD, dan Baseline

| No | Sumber | Deskripsi Konflik | Dampak & Penanganan Arsitektur |
| :--- | :--- | :--- | :--- |
| **K1** | DFD Level 1 & 2 vs. PRD | DFD `P1 Kelola Penjualan` hanya menampilkan panah baca `Harga / stok` dari `D1` ke `P1`, tanpa panah balik pengurangan stok ke `D1`; sedangkan PRD mewajibkan pengurangan stok saat penjualan. | Mengikuti kebutuhan operasional PRD + Master Plan: proses penjualan wajib memvalidasi dan mengurangi stok pada `products` (`D1`) secara atomik. |
| **K2** | DFD Teks vs. DFD Diagram & PRD | Teks DFD menyatakan *Karyawan memasukkan permohonan*, diagram DFD Level 1 menghubungkan *Pemohon -> P3*, dan PRD Sheet 2 mencantumkan user flow *Pemohon Produk* (dengan sisa label template `"Dapur / Bar"`). | Mengikuti **Keputusan Baseline #1**: pada versi awal tidak ada akun login Pemohon; `Karyawan` mencatat permohonan atas nama `Pemohon`, dengan menyimpan identitas Pemohon dan `user_id` Karyawan pencatat. |
| **K3** | DFD Level 1 (`P5`) vs. PRD (`FR-06`) | PRD `FR-06` hanya menyebut laporan penjualan, pembelian, dan persediaan; sedangkan DFD Context & Level 1 `P5` secara eksplisit menyertakan **laporan permohonan**. | `Reports` diperluas agar mencakup keempat laporan tersebut: Penjualan, Pembelian, Persediaan/Stok, dan Permohonan Produk. |
| **K4** | PRD/DFD vs. Baseline Pembatalan & Retur | Triangle POS memiliki modul `SalesReturn` & `PurchasesReturn`, sedangkan PRD/DFD tidak mencantumkan proses retur maupun pembatalan transaksi. | Mengikuti **Keputusan Baseline #8 & #10**: modul retur bawaan tidak dijadikan fitur operasional utama (dibatasi/disembunyikan), sedangkan kesalahan atau pembatalan transaksi ditangani melalui mekanisme eksplisit `Void/Cancel` dengan pencatatan pembalik. |
