# Alur Proses Bisnis — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Spesifikasi Alur Proses, Status, Aktor, serta Dampak Stok & Keuangan  
> **Acuan:** PRD Toko Utara, DFD Level 0–2, dan Keputusan Baseline Proyek.

---

## 1. Proses Penjualan (POS & Transaksi Penjualan)

### Aktor & Pemicu
- **Aktor:** `Pembeli` (eksternal) dan `Karyawan / Kasir` (atau `Pemilik`).
- **Acuan DFD:** Proses 1 (`Kelola Penjualan`) dan Level 2 (`1.1` Terima Pilihan Barang, `1.2` Cek Harga dan Stok, `1.3` Hitung Total, `1.4` Catat Pembayaran, `1.5` Serahkan Barang / Nota).

### Langkah Proses
1. Kasir membuka halaman POS (`create_pos_sales`). Pelanggan default `"Pelanggan Umum"` otomatis terpilih (dapat diganti jika pembeli terdaftar).
2. Kasir mencari/memilih produk (termasuk ukuran/varian yang merupakan SKU tersendiri) dan mengisi kuantitas (`qty >= 1`).
3. Sistem menampilkan harga jual & stok terbaru dari tabel `products`.
4. Kasir menekan checkout, memilih metode pembayaran (`Cash`, `Bank Transfer`, dll.), dan memasukkan nominal dibayar (`paid_amount`).
5. **Validasi Backend (dalam `DB::transaction()`):**
   - Ambil seluruh item keranjang dan kunci baris produk di DB (`Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()`).
   - Verifikasi `qty >= 1` dan `product->product_quantity >= qty` untuk setiap item. Jika ada yang kurang, batalkan transaksi (*rollback*) dan kembalikan pesan galat yang jelas.
   - Hitung ulang **di server**: `unit_price`, diskon item, pajak item, `sub_total`, diskon global, pajak global, `shipping_amount`, dan `total_amount` berdasarkan harga produk dari database (tidak memercayai `total_amount` dari hidden input client).
   - Hitung `due_amount = max(0, total_amount - paid_amount)` dan tentukan `payment_status`:
     - `Paid` jika `paid_amount >= total_amount` (kembalian dihitung di tampilan/nota, yang tercatat sebagai pelunasan maksimal sebesar `total_amount` atau catat `paid_amount` aktual sesuai kebijakan pelunasan — *lihat catatan pelunasan di Bagian 7*).
     - `Partial` jika `0 < paid_amount < total_amount`.
     - `Unpaid` jika `paid_amount == 0`.
6. Simpan record `sales` (`status = 'Completed'`, `created_by = auth()->id()`) dan `sale_details`.
7. Kurangi `products.product_quantity -= qty`.
8. Jika `paid_amount > 0`, buat record `sale_payments` (`status = 'Valid'`, `created_by = auth()->id()`).
9. Bersihkan keranjang (`Cart::instance('sale')->destroy()`) dan arahkan ke tampilan detail / cetak nota HTML (`window.print()`).

### Dampak Status, Stok, dan Keuangan
- **Status:** langsung `Completed` pada POS (atau `Pending` -> `Completed` jika melalui form penjualan non-POS).
- **Stok:** berkurang sejumlah `qty` saat status menjadi `Completed`.
- **Keuangan:** `sales.total_amount` bertambah ke omzet penjualan; `sale_payments.amount` (maks. sebesar tagihan efektif) tercatat sebagai kas masuk.

---

## 2. Proses Pembelian Stok dan Penerimaan Barang

### Aktor & Pemicu
- **Aktor:** `Karyawan` (pencatat permintaan/penerimaan), `Pemilik` (pengambil keputusan persetujuan), `Supplier` (eksternal).
- **Acuan DFD:** Proses 4 (`Kelola Pembelian`).

### Siklus Status Pembelian
`Pending` $\rightarrow$ `Approved` $\rightarrow$ `Completed`  
*(atau `Pending`/`Approved`/`Completed` $\rightarrow$ `Cancelled` sesuai aturan pembatalan)*

### Langkah Proses
1. **Pengajuan Pembelian (`Pending`) — oleh Karyawan / Pemilik (`create_purchases`):**
   - Memilih `Supplier`, memasukkan daftar produk, kuantitas rencana beli, dan harga beli negosiasi.
   - Backend menghitung ulang subtotal & total pembelian.
   - Menyimpan `purchases` dengan `status = 'Pending'`, `payment_status = 'Unpaid'`, `created_by = auth()->id()`.
   - **Dampak Stok & Keuangan:** Stok **BELUM bertambah**; belum dianggap hutang pembelian selesai.
2. **Persetujuan Pembelian (`Approved`) — khusus oleh Pemilik (`approve_purchases`):**
   - Pemilik meninjau pengajuan pembelian berstatus `Pending`.
   - Jika disetujui: status berubah menjadi `Approved`, `approved_by = auth()->id()`, `approved_at = now()`. Pesanan disampaikan ke `Supplier`.
   - Jika ditolak sebelum dipesan: status berubah menjadi `Cancelled` (`cancel_reason` dicatat).
   - **Dampak Stok:** Tetap **BELUM bertambah** (barang belum datang).
3. **Konfirmasi Penerimaan Barang & Faktur (`Completed`) — oleh Karyawan berizin / Pemilik (`complete_purchases`):**
   - Dilakukan ketika barang fisik dan faktur dari `Supplier` benar-benar diterima di toko.
   - **Validasi Idempoten (dalam `DB::transaction()`):**
     - Kunci baris `purchases` dengan `lockForUpdate()`.
     - Pastikan `$purchase->status === 'Approved'` dan `$purchase->completed_at === null`. Jika sudah `Completed`, tolak request untuk mencegah penambahan stok ganda.
     - Kunci seluruh baris `products` terkait (`orderBy('id')->lockForUpdate()`).
     - Tambahkan `products.product_quantity += purchase_detail.quantity`.
     - Set `status = 'Completed'`, `completed_by = auth()->id()`, `completed_at = now()`.
     - *(Opsional sesuai konfirmasi: apakah `product_cost` pada master `products` diperbarui otomatis atau tetap manual oleh Pemilik — dicatat sebagai `BELUM DIKONFIRMASI` di `open-decisions.md`).*

### Pencegahan Penambahan Stok Ganda
- Pengajuan baru (`store()`) hanya diizinkan membuat status `Pending` (kecuali oleh `Owner` jika memilih langsung `Completed` pada pencatatan faktur langsung — bila diizinkan tetap melalui logika transisi tunggal dengan pengecekan `completed_at === null`).
- Pengeditan item pembelian (`edit`/`update`) **hanya diizinkan saat status `Pending`**. Setelah `Approved` atau `Completed`, daftar item terkunci.

---

## 3. Proses Permohonan Penyediaan Produk

### Aktor & Pemicu
- **Aktor:** `Pemohon` (eksternal, menyampaikan ke toko), `Karyawan` (pencatat & pelaksana pemenuhan), `Pemilik` (peninjau/persetujuan).
- **Acuan DFD:** Proses 3 (`Kelola Permohonan`).

### Siklus Status Permohonan (Baseline #2)
`Pending` $\rightarrow$ `Approved` $\rightarrow$ `Fulfilled`  
atau `Pending` $\rightarrow$ `Rejected`

### Langkah Proses
1. **Pencatatan Permohonan (`Pending`) — oleh Karyawan / Pemilik (`create_product_requests`):**
   - Karyawan menginput `requester_name`, `requester_contact` (opsional), `request_date`, `requested_product_name`, `requested_variant` (ukuran/merek), `requested_quantity`, `category_id` (opsional), `product_id` (opsional jika barang sudah ada di katalog), dan `notes`.
   - Sistem menghasilkan `reference` (`REQ-xxxxx`), menyimpan `status = 'Pending'`, `recorded_by = auth()->id()`.
2. **Peninjauan Permohonan (`Approved` / `Rejected`) — khusus oleh Pemilik (`review_product_requests`):**
   - Pemilik membuka daftar permohonan `Pending` dan memutuskan:
     - **Approve (`Approved`):** menyetujui pengadaan/penyediaan produk.
     - **Reject (`Rejected`):** menolak permohonan (disarankan wajib mengisi `review_note`).
   - Sistem mencatat `reviewed_by = auth()->id()`, `reviewed_at = now()`, `review_note`.
   - **Batasan Baseline:** Status `Approved` **TIDAK** otomatis membuat `Purchase` atau `Product` baru.
3. **Pencatatan Pemenuhan (`Fulfilled`) — oleh Karyawan / Pemilik (`fulfill_product_requests`):**
   - Hanya permohonan berstatus `Approved` yang dapat ditandai `Fulfilled` setelah barang tersedia di toko / ditindaklanjuti secara manual.
   - Sistem mencatat `fulfilled_by = auth()->id()`, `fulfilled_at = now()`, `fulfillment_note`.

### Dampak Stok & Keuangan
- **Nol dampak langsung** pada `products.product_quantity` maupun kas/keuangan. Penambahan stok tetap melalui proses `Purchase` (`Completed`).

---

## 4. Proses Penyesuaian Stok (`Adjustment`)

### Aktor & Pemicu
- **Aktor:** `Pemilik` (atau `Karyawan` bila diberi izin khusus — *belum dikonfirmasi*).
- **Tujuan:** Koreksi resmi stok fisik (stok opname, barang rusak/kadaluarsa/hilang).

### Langkah Proses
1. Aktor membuat dokumen penyesuaian (`date`, `note`, daftar produk, `type`: `add` atau `sub`, `quantity >= 1`).
2. **Validasi Backend (dalam `DB::transaction()`):**
   - Kunci baris produk dengan `lockForUpdate()` terurut `id`.
   - Jika `type === 'sub'`, pastikan `product_quantity >= quantity`. Jika tidak cukup, batalkan transaksi.
   - Mutasi `product_quantity` sesuai tipe (`+` atau `-`), simpan `adjustments` (`created_by = auth()->id()`) dan `adjusted_products`.
3. **Integritas Historis:** Penyesuaian yang sudah tersimpan **tidak boleh diedit atau dihapus fisik**; jika ada kesalahan hitung, buat penyesuaian koreksi baru agar riwayat selisih stok tidak hilang.

---

## 5. Proses Pembatalan Penjualan (`Void / Cancel`)

### Prinsip Desain (Baseline #8)
- Transaksi penjualan `Completed` **tidak boleh dihapus fisik (`DELETE`)**.
- Pembatalan (`Void`) dibedakan dari retur barang: `Void` membatalkan seluruh transaksi (mis. salah input kasir, pembeli batal sebelum barang dibawa keluar, pembayaran gagal) dengan alasan yang terdokumentasi.

### Analisis Kondisi Barang, Stok, dan Pembayaran Saat Pembatalan Penjualan
1. **Kondisi yang Diperiksa:**
   - Status penjualan saat ini wajib `Completed` (atau `Pending`). Transaksi yang sudah `Cancelled` ditolak agar tidak terjadi pengembalian stok dua kali (*double restock*).
2. **Langkah Atomik (dalam `DB::transaction()`):**
   - Kunci record `sales` dengan `lockForUpdate()`.
   - Wajib isi `cancel_reason` (min. karakter wajar, mis. 5 karakter) oleh aktor berizin (`void_sales`, yakni `Owner`).
   - Jika `status === 'Completed'`: kunci semua baris `products` pada `sale_details` (yang `product_id !== null`) dan **kembalikan stok** `product_quantity += sale_detail.quantity`.
   - **Dampak Pembayaran:** Semua record `sale_payments` yang berstatus `Valid` pada transaksi tersebut ditandai menjadi `status = 'Void'` (dan dapat dicatat entri pembalik / catatan pengembalian dana ke pembeli pada `note`), lalu pada header `sales` ditetapkan: `status = 'Cancelled'`, `payment_status = 'Void'`, `cancelled_by = auth()->id()`, `cancelled_at = now()`, `cancel_reason`.
3. **Dampak Laporan:**
   - Query laporan penjualan bersih (`Completed`) dan `HomeController` hanya menghitung `status = 'Completed'` dan pembayaran `status = 'Valid'`, sehingga omzet, Laba/Rugi, dan kas bersih otomatis tidak menghitung transaksi `Cancelled`, namun riwayat pembatalan tetap tampak di daftar transaksi & audit.

---

## 6. Proses Pembatalan Pembelian (`Void / Cancel`)

### Analisis Kondisi Barang, Stok, dan Pembayaran Saat Pembatalan Pembelian
1. **Pembelian `Pending` atau `Approved` (Barang Belum Diterima):**
   - Stok belum pernah bertambah.
   - Jika belum ada pembayaran `Valid` (`paid_amount == 0`): status langsung diubah menjadi `Cancelled`, `cancelled_by`, `cancelled_at`, `cancel_reason`.
   - Jika sudah ada uang muka (`sale/purchase payment` `Valid`): pembayaran ditandai `Void` (menandakan dana perlu dikembalikan supplier / diselesaikan secara finansial).
2. **Pembelian `Completed` (Stok Sudah Sempat Bertambah):**
   - **Validasi Krusial Stok:** Sebelum mengizinkan pembatalan pembelian `Completed`, backend mengunci semua `products` terkait dan **wajib memeriksa apakah `products.product_quantity >= purchase_detail.quantity`** untuk setiap item.
   - **Mengapa:** Jika sebagian barang dari pembelian tersebut **sudah terjual** ke pembeli, pengurangan balik penuh akan membuat stok produk menjadi **negatif**. Dalam kasus tersebut, pembatalan penuh pembelian **wajib ditolak** oleh sistem, dan koreksi harus dilakukan melalui penyesuaian stok atau penyelesaian terpisah.
   - Jika stok masih mencukupi seluruhnya: kurangi kembali `product_quantity -= purchase_detail.quantity`, tandai `purchase_payments` terkait menjadi `Void`, ubah `purchases.status = 'Cancelled'`, `payment_status = 'Void'`, serta isi `cancelled_by`, `cancelled_at`, `cancel_reason`.

---

## 7. Proses Pembayaran dan Pelunasan (`SalePayments` & `PurchasePayments`)

### Aturan Bisnis & Integritas
1. **Pembayaran Awal Saat Transaksi:**
   - Pada penjualan POS, umumnya dibayar lunas (`Paid`). Jika `paid_amount < total_amount` dan toko mengizinkan tempo/kasbon (*perlu konfirmasi A8*), tercatat `Partial` atau `Unpaid` dengan `due_amount > 0`.
   - Jika `paid_amount > total_amount` pada pembayaran tunai POS (uang pembeli lebih besar sebagai kembalian), yang dicatat sebagai `sale.paid_amount` dan `sale_payments.amount` adalah **sebesar `total_amount`** (`due_amount = 0`, `payment_status = 'Paid'`), bukan uang kembalian masuk sebagai pendapatan. *(Catatan: pada Triangle POS asli, tidak ada kolom `change_amount`, sehingga kelebihan bayar akan membuat `due_amount` negatif jika tidak dibatasi! Ini wajib dicegah saat implementasi.)*
2. **Pelunasan Susulan (`store` pada `SalePaymentsController` & `PurchasePaymentsController`):**
   - Wajib kunci record induk (`Sale` / `Purchase`) dengan `lockForUpdate()`.
   - Tolak pembayaran jika transaksi induk berstatus `Cancelled` (atau pada pembelian masih `Pending` bila kebijakan melarang bayar sebelum disetujui).
   - Validasi `0 < amount <= due_amount` agar tidak terjadi overpayment / `due_amount` negatif.
   - Hitung ulang `paid_amount` dan `due_amount` langsung dari penjumlahan `payments` berstatus `Valid` (`SUM(amount)`) agar bebas dari akumulasi kesalahan pembulatan.
3. **Penghapusan / Koreksi Pembayaran:**
   - Pembayaran yang keliru pada transaksi aktif tidak dihapus diam-diam tanpa rekalkulasi; jika dilakukan void pada satu baris pembayaran, sistem harus mengunci induknya dan menghitung ulang `paid_amount`, `due_amount`, dan `payment_status`.
