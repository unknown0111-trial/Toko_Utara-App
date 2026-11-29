# Rencana Pengujian (Test Plan) — Sistem Informasi Manajemen Toko Utara

> **Dokumen:** Phase 1 — Strategi & Rancangan Kasus Uji  
> **Framework Pengujian:** PHPUnit `^10.0` (berdasarkan `composer.json` & `phpunit.xml`) + Pengujian Manual Terstruktur.  
> **Status Saat Ini:** Belum ada pengujian domain yang dijalankan pada Phase 1 (baru tersedia stub `ExampleTest.php`). Tidak ada klaim lulus pada fase ini.

---

## 1. Strategi & Infrastruktur Pengujian

1. **Lingkungan Test Terisolasi:**
   - Gunakan database pengujian terpisah (`DB_DATABASE` khusus testing di `.env.testing` atau konfigurasi `phpunit.xml` yang disetujui saat Phase 2) dengan trait `RefreshDatabase` agar pengujian tidak pernah menyentuh database pengembangan/produksi.
   - Uji memakai MySQL (bukan SQLite saja) terutama untuk kasus uji **Concurrency & `lockForUpdate()`**, karena mekanisme row-locking InnoDB MySQL berbeda dengan SQLite.
2. **Jenis Pengujian:**
   - **Unit Test:** Perhitungan total/diskon/pajak/due amount, validasi transisi status (`Pending` -> `Approved` -> `Completed` -> `Cancelled`, dan `ProductRequest`), format mata uang IDR (`format_currency()`).
   - **Feature / Integration Test:** HTTP endpoints, middleware `auth`, `Gate`/`FormRequest` RBAC, mutasi DB atomik, rollback saat galat, Livewire component state (`Checkout`, `ProductCart`, `Reports`).
   - **Concurrency Verification Test:** Simulasi dua transaksi paralel atau berurutan dengan stok tipis untuk membuktikan tidak terjadi *overselling* dan stok negatif.
   - **Manual End-to-End Test:** Alur browser nyata (POS checkout, cetak HTML `window.print()`, persetujuan pembelian oleh Pemilik, pelaporan).

---

## 2. Daftar Kasus Uji Kritis

### 2.1 Authentication & Authorization (RBAC)
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `AUT-01` | Positif | Login dengan kredensial valid (`Owner` & `Employee` aktif) | Berhasil masuk ke `/home`, session terbentuk |
| `AUT-02` | Negatif | Login dengan password salah atau user `is_active = 0` | Ditolak login, session tidak dibuat |
| `AUT-03` | Negatif | Akses halaman `/app/pos`, `/products`, `/purchases`, `/product-requests`, `/sales-report` tanpa login | Redirect ke halaman login |
| `AUT-04` | Positif | Logout menghancurkan session & cart POS | Session berakhir, kembali ke login |
| `RBAC-01` | Negatif | `Employee` mengakses `/users`, `/roles`, `/settings`, `/profit-loss-report`, `/sales-report`, `/purchases-report`, `/inventory-report` | HTTP `403 Forbidden` (di controller/backend, bukan hanya menu hilang) |
| `RBAC-02` | Negatif | `Employee` memanggil endpoint chart dashboard (`/sales-purchases/chart-data`, `/current-month/chart-data`, `/payment-flow/chart-data`) | HTTP `403 Forbidden` |
| `RBAC-03` | Negatif | `Employee` tanpa `edit_product_prices` mengirim `PATCH /products/{id}` dengan mengubah `product_price` atau `product_cost` | Ditolak (`403` / validasi gagal) dan harga di DB tidak berubah |
| `RBAC-04` | Negatif | `Employee` mengirim `POST /purchases/{id}/approve` atau `POST /product-requests/{id}/review` atau `POST /sales/{id}/void` | HTTP `403 Forbidden` |
| `RBAC-05` | Positif | `Employee` mengakses `GET /app/pos` dan `GET /sales/pos/print/{id}` | HTTP `200 OK` (dengan izin `create_pos_sales` & `show_sales`) |
| `RBAC-06` | Negatif | User tanpa `show_sales` / `show_purchases` mengakses route cetak/PDF penjualan atau pembelian | HTTP `403 Forbidden` |
| `RBAC-07` | Negatif | Akses fitur modul di luar scope (`expenses`, `quotations`, `sale-returns`, `purchase-returns`) oleh `Employee` atau `Owner` (jika dinonaktifkan) | HTTP `403` / `404` |

### 2.2 Produk & Kategori
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `PRD-01` | Positif | Pemilik membuat produk dengan kategori Toko Utara, `product_quantity = 0`, harga IDR besar (mis. `25000000`) | Tersimpan sukses tanpa overflow 32-bit INT |
| `PRD-02` | Negatif | Input `product_code` duplikat atau `product_quantity < 0` atau `product_price < 0` | Gagal validasi, tidak tersimpan |
| `PRD-03` | Negatif | Menghapus kategori yang masih memiliki produk, atau menghapus produk yang sudah tercatat di `sale_details` / `purchase_details` | Penghapusan ditolak dengan pesan jelas, integritas histori terjaga |
| `PRD-04` | Edge | Uji `CustomersController::update()` dengan role yang punya izin `edit_customers` | Berhasil update (memastikan bug `update_customers` telah teratasi) |

### 2.3 Checkout POS, Perhitungan Total, & Validasi Stok
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `POS-01` | Positif | Checkout POS dengan `"Pelanggan Umum"`, 2 produk berbeda, metode Cash, bayar lunas | `Sale` (`Completed`), 2 `SaleDetails`, 1 `SalePayment` (`Valid`), stok kedua produk berkurang tepat |
| `POS-02` | Negatif | Checkout dengan `qty` melebihi `product_quantity` di DB | Transaksi rollback penuh; stok tidak berubah; `Sale` tidak dibuat |
| `POS-03` | Negatif | Client memanipulasi hidden input `total_amount` menjadi `1` (tampering harga) saat POST `/app/pos` | Server mengabaikan total client, menghitung ulang dari harga DB, menyimpan total sebenarnya (atau menolak mismatch jika ketat) |
| `POS-04` | Edge | Pembayaran tunai lebih besar dari total belanja (uang kembalian, mis. total `50.000`, dibayar `100.000`) | `paid_amount` tercatat efektif `50.000`, `due_amount = 0`, `payment_status = 'Paid'` (tidak menjadi `due_amount` negatif) |
| `POS-05` | Edge | Checkout dengan keranjang kosong atau `qty <= 0` | Ditolak validasi, tidak membuat transaksi kosong |
| `POS-06` | Negatif | Simulasi kegagalan DB di tengah penyimpanan `SaleDetails` | Seluruh transaksi rollback: header `Sale` & mutasi stok kembali utuh |
| `CON-01` | Concurrency | Dua transaksi POS memesan produk yang sama (stok awal `5`, transaksi A minta `3`, transaksi B minta `4`) secara berurutan/simultan dengan `lockForUpdate()` | Satu transaksi sukses (stok sisa `2`), transaksi kedua ditolak karena stok tidak cukup; stok akhir tidak pernah negatif (`>= 0`) |

### 2.4 Pembelian & Penerimaan Barang
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `PUR-01` | Positif | `Employee` (dengan izin `create_purchases`) membuat pengajuan pembelian (`Pending`) | Tersimpan sebagai `Pending`; **stok produk belum bertambah** |
| `PUR-02` | Positif | `Owner` menyetujui pembelian (`Pending` -> `Approved`) | Status berubah ke `Approved`, `approved_by` terisi; **stok tetap belum bertambah** |
| `PUR-03` | Positif | Penerimaan barang dikonfirmasi (`Approved` -> `Completed`) | Status menjadi `Completed`, `completed_at` terisi, **stok bertambah tepat 1x** |
| `PUR-04` | Negatif / Edge | Double-submit / pemanggilan ulang aksi `complete` pada pembelian yang sudah `Completed` | Ditolak secara idempoten; **stok tidak bertambah dua kali** |
| `PUR-05` | Negatif | `Employee` mencoba mengedit detail item pembelian yang sudah `Approved` atau `Completed` | Ditolak (`403` / validasi status) |

### 2.5 Permohonan Produk (`ProductRequest`)
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `REQ-01` | Positif | `Employee` mencatat permohonan baru atas nama `Pemohon` (isi nama pemohon, nama barang, varian/ukuran, qty) | Tersimpan berstatus `Pending`, `recorded_by = employee->id`, `reference` unik |
| `REQ-02` | Positif | `Owner` mengubah status `Pending` -> `Approved` atau `Rejected` | Status berubah, `reviewed_by` & `reviewed_at` terisi; **tidak membuat PO/Produk otomatis** |
| `REQ-03` | Positif | `Employee` menandai permohonan `Approved` -> `Fulfilled` | Status menjadi `Fulfilled`, `fulfilled_by` & `fulfilled_at` terisi |
| `REQ-04` | Negatif | Mencoba menandai permohonan `Pending` atau `Rejected` langsung ke `Fulfilled` | Transisi status invalid ditolak |
| `REQ-05` | Negatif | `Employee` mencoba approve/reject permohonan | HTTP `403 Forbidden` |

### 2.6 Pembayaran & Pelunasan
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `PAY-01` | Positif | Penjualan kredit/partial (`total 100.000`, `paid 40.000`, `due 60.000`) lalu pelunasan susulan `60.000` | `paid_amount = 100.000`, `due_amount = 0`, `payment_status = 'Paid'` |
| `PAY-02` | Negatif | Input pelunasan melebihi `due_amount` atau nominal `<= 0` | Ditolak validasi |
| `PAY-03` | Negatif | Input pelunasan pada transaksi yang berstatus `Cancelled` | Ditolak |

### 2.7 Pembatalan Transaksi (`Void / Cancel`)
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `VOID-01` | Negatif | Mencoba `DELETE /sales/{id}` atau `DELETE /purchases/{id}` pada transaksi berstatus `Completed` | Ditolak; record tidak terhapus fisik |
| `VOID-02` | Positif | `Owner` melakukan `Void` pada penjualan `Completed` dengan `cancel_reason` | Status `Cancelled`, `payment_status = 'Void'`, `sale_payments` menjadi `Void`, stok produk kembali sejumlah `qty`, record tetap tersimpan |
| `VOID-03` | Edge | Memanggil `Void` dua kali pada penjualan yang sudah `Cancelled` | Ditolak (mencegah pengembalian stok ganda) |
| `VOID-04` | Positif | `Owner` melakukan `Void` pada pembelian `Completed` saat stok barang hasil pembelian masih utuh | Status `Cancelled`, stok berkurang kembali sejumlah `qty`, `purchase_payments` menjadi `Void` |
| `VOID-05` | Negatif | `Owner` mencoba `Void` pembelian `Completed` padahal sebagian barang sudah terjual (stok saat ini `< qty` pembelian) | Ditolak dengan pesan jelas; stok tidak boleh menjadi negatif |

### 2.8 Penyesuaian Stok & Laporan
| ID | Jenis | Skenario Uji | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| `ADJ-01` | Negatif | Penyesuaian `sub` melebihi stok saat ini | Ditolak; stok tidak menjadi negatif |
| `RPT-01` | Positif | Filter laporan penjualan & pembelian dengan `start_date == end_date` (hari yang sama) | Berhasil tampil tanpa error `before:end_date` |
| `RPT-02` | Positif | Perhitungan Profit/Loss dengan item ber-`quantity > 1` dan transaksi `Cancelled` di DB | `quantity` dikalikan dengan `product_cost`; transaksi `Cancelled` tidak dihitung sebagai omzet/pembelian aktif |
| `RPT-03` | Positif | Laporan Stok/Persediaan & Laporan Permohonan Produk | Menampilkan stok akurat dan rekap status permohonan sesuai filter tanggal/status/kategori |
