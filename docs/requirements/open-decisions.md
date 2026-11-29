# Daftar Keputusan Terbuka & Asumsi — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Pelacakan Asumsi, Konflik, dan Keputusan yang Membutuhkan Konfirmasi  
> **Aturan:** Setiap poin yang belum memiliki keputusan eksplisit di baseline ditandai **`BELUM DIKONFIRMASI`**. Tidak ada keputusan sepihak untuk aturan bisnis yang belum disetujui.

---

## 1. Keputusan yang Membutuhkan Konfirmasi Pemilik Proyek (`BELUM DIKONFIRMASI`)

| ID | Topik | Deskripsi / Pilihan | Rekomendasi Teknis Phase 1 | Status |
| :--- | :--- | :--- | :--- | :--- |
| **DEC-01** | **Hak Akses `Karyawan` pada Master Produk** | DFD P2 (`Kelola Data Barang`) menggambar `Karyawan` mengirim `Data produk` ke `D1`, namun Baseline #6 mewajibkan pembatasan perubahan harga. Apakah `Karyawan` diizinkan **tambah/ubah produk (non-harga)** seperti nama, kategori, gambar, ataukah `Karyawan` hanya **melihat** produk sementara tambah/ubah seluruh produk dilakukan oleh `Pemilik`? | Izinkan `Karyawan` melihat produk (`access_products`, `show_products`) dan opsional membuat/mengubah info non-harga, sementara perubahan `product_cost` & `product_price` (`edit_product_prices`) dikunci hanya untuk `Pemilik`. | **BELUM DIKONFIRMASI** |
| **DEC-02** | **Hak Akses `Karyawan` pada Penyesuaian Stok (`Adjustment`), Supplier, dan Pembayaran Pembelian** | Apakah `Karyawan` boleh membuat penyesuaian stok (`create_adjustments`), menambah/mengubah data supplier, atau mencatat pembayaran ke supplier (`access_purchase_payments`); atau hanya `Pemilik`? | Batasi `create_adjustments`, mutasi `Supplier`, dan `access_purchase_payments` untuk `Pemilik` terlebih dahulu agar risiko kebocoran stok/kas minim, sementara `Karyawan` fokus pada POS, permohonan, pengajuan pembelian, dan penerimaan barang. | **BELUM DIKONFIRMASI** |
| **DEC-03** | **Penjualan Tempo / Kredit (Kasbon) vs. Lunas Tunai di POS** | Triangle POS mendukung pembayaran `Partial` dan `Unpaid` (hutang pelanggan). Apakah Toko Utara mengizinkan penjualan eceran dibayar sebagian/belum lunas oleh `"Pelanggan Umum"`, atau transaksi `"Pelanggan Umum"` wajib lunas (`paid_amount >= total_amount`) sementara hutang hanya untuk pelanggan terdaftar (jika ada)? | Wajibkan `"Pelanggan Umum"` membayar lunas di POS (`paid_amount >= total_amount`) agar tidak muncul piutang anonim yang tidak bisa ditagih; transaksi `Partial`/`Unpaid` hanya untuk pelanggan teridentifikasi (bila fitur tempo diaktifkan). | **BELUM DIKONFIRMASI** |
| **DEC-04** | **Pembaruan Otomatis Harga Beli (`product_cost`) Saat Pembelian Selesai** | Ketika pembelian stok dari supplier dikonfirmasi `Completed` dengan harga beli baru dari faktur, apakah `products.product_cost` di master barang otomatis diperbarui ke harga beli terakhir, atau tetap diubah manual oleh `Pemilik`? | Tetap manual oleh `Pemilik` (atau hanya ubah melalui izin `edit_product_prices`) untuk menjaga konsistensi aturan pembatasan perubahan harga (Baseline #6) dan menghindari perubahan margin mendadak. | **BELUM DIKONFIRMASI** |
| **DEC-05** | **Atribut Opsional `product_variant` pada Tabel `products`** | Baseline #3 menetapkan setiap ukuran/varian dicatat sebagai SKU tersendiri di `products`, dan meminta evaluasi atribut tambahan tanpa mengubah struktur sebelum ada justifikasi. Apakah cukup menuliskan ukuran/varian di `product_name` (nol perubahan tabel `products`), atau perlu menambah 1 kolom nullable `product_variant` (mis. `XL`, `50ml`) agar terstruktur di nota & pencarian? | Secara teknis kolom opsional `product_variant` membantu tampilan nota dan filter ukuran pakaian/parfum tanpa kompleksitas tabel varian; namun jika penulisan di `product_name` dianggap cukup oleh pemilik, kolom tersebut tidak perlu ditambahkan. | **BELUM DIKONFIRMASI** |
| **DEC-06** | **Finalisasi Skema Penyimpanan Uang: `BIGINT * 100` vs. Refaktor Penuh** | Baseline #7 meminta evaluasi `BIGINT` (`* 100`) sebagai kompatibilitas awal dan analisis risiko. Mohon konfirmasi apakah disetujui menggunakan **`BIGINT` dengan kontrak `* 100` + tampilan IDR 0 desimal** pada seluruh modul inti. | Sangat direkomendasikan memilih `BIGINT` (`* 100`) demi stabilitas, kompatibilitas `shoppingcart` & modul existing, serta zero data rewrite. | **BELUM DIKONFIRMASI** |
| **DEC-07** | **Batas Waktu / Syarat Void Penjualan & Penanganan Pengembalian Dana** | Apakah `Void` penjualan oleh `Pemilik` dibatasi hanya untuk hari yang sama / semua transaksi, dan untuk transaksi `Completed` yang dibatalkan setelah uang diterima, cukup ditandai `payment_status = Void` pada `sale_payments` yang ada? | Izinkan `Owner` melakukan `Void` kapan saja dengan `cancel_reason` wajib dan tandai `sale_payments.status = 'Void'` untuk kejelasan laporan kas bersih. | **BELUM DIKONFIRMASI** |
| **DEC-08** | **Stok Awal `0` Saat Membuat Produk Baru** | `StoreProductRequest` bawaan memaksa `product_quantity` minimal `1`. Untuk katalog awal sebelum barang datang dari supplier, bolehkah produk dibuat dengan stok awal `0`? | Izinkan `min:0` agar produk baru dapat didaftarkan sebelum penerimaan pembelian stok pertama. | **BELUM DIKONFIRMASI** |
| **DEC-09** | **Pencatatan Penjualan Non-POS (`/sales/create`) & Edit Penjualan/Pembelian `Completed`** | Triangle POS punya dua jalur penjualan: POS (`/app/pos`) dan form Sales (`/sales/create`). Apakah `sales/create` tetap dibuka untuk `Pemilik`, dan apakah disetujui bahwa transaksi `Completed` **dikunci dari Edit** (koreksi hanya via `Void`)? | Kunci transaksi `Completed` dari `edit` bebas (koreksi hanya lewat `Void`) agar integritas riwayat, nota tercetak, dan stok tidak bisa diubah diam-diam. | **BELUM DIKONFIRMASI** |
| **DEC-10** | **Akses Laporan Operasional di Dashboard & Menu** | Apakah seluruh 4 laporan inti (Penjualan, Pembelian, Stok, Permohonan) + `Profit/Loss` & `Payments` hanya boleh diakses `Pemilik`, atau ada laporan tertentu (mis. cek daftar stok / daftar permohonan) yang boleh dilihat `Karyawan`? | Laporan keuangan & rekap operasional (`Reports` & stats dashboard) khusus `Pemilik`; `Karyawan` tetap dapat melihat stok per produk di halaman `Products` dan status permohonan di modul `ProductRequest`. | **BELUM DIKONFIRMASI** |
| **DEC-11** | **Lingkungan Eksekusi Lokal (PHP, MySQL, Composer, Node)** | Pada pemeriksaan sandbox Phase 0, `php` belum ditemukan di `PATH` sandbox dan `phpunit.xml` mengomentari SQLite. Di mana lokasi runtime `PHP 8.1+`, `MySQL`, `Composer`, dan `Node/NPM` yang akan dipakai pada Phase 2–8? | Diperlukan informasi path atau pembukaan workspace/terminal yang terhubung ke stack Laravel lokal agar pengujian otomatis dapat dijalankan. | **BELUM DIKONFIRMASI** |

---

## 2. Daftar Asumsi Teknis Sementara Phase 1

Selama menunggu konfirmasi `DEC-01` s.d. `DEC-11`, rancangan Phase 1 menggunakan asumsi kerja berikut (seluruhnya dapat disesuaikan sebelum Phase 2 dimulai):
1. Target DBMS adalah **MySQL 8.x / MariaDB dengan storage engine InnoDB** (diperlukan agar `DB::transaction()` dan `SELECT ... FOR UPDATE` / `lockForUpdate()` berfungsi penuh).
2. Bahasa antarmuka utama bagi pengguna Toko Utara nantinya dapat tetap mengikuti struktur Blade existing dengan penyesuaian label ke Bahasa Indonesia secara bertahap pada komponen baru/yang diubah, atau tetap bilingual konsisten.
3. Tidak ada integrasi printer thermal ESC/POS driver khusus di luar dialog cetak browser (`window.print()`) pada versi awal.
4. Modul `Expense`, `Quotation`, `SalesReturn`, dan `PurchasesReturn` tetap ada di kode sumber tetapi tidak digunakan dalam operasional harian Toko Utara sampai ada persetujuan perubahan scope.

---

## 3. Daftar Fitur Tambahan yang Ditunda (Baseline #10)

Sesuai Keputusan Baseline #10, item berikut **TIDAK** dimasukkan ke rencana implementasi saat ini dan baru dapat diproses melalui proposal `docs/requirements/scope-changes.md`:
1. Tabel `stock_movements` terpisah (buku besar pergerakan stok).
2. Notifikasi real-time / email untuk permohonan atau stok menipis.
3. Tabel `audit_logs` umum lintas seluruh modul.
4. Widget/dashboard tambahan `Low Stock Alert`.
5. Ekspor laporan khusus tambahan di luar tampilan web/print yang diperlukan.
6. Otomatisasi pembuatan `Purchase Order` / `Product` dari `ProductRequest` berstatus `Approved`.
