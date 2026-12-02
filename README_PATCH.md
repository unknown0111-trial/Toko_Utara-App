# Toko Utara - Patch Transaksi Penjualan & Rupiah

Paket ini adalah **overlay** untuk repository `unknown0111-trial/Toko_Utara-App`, berdasarkan branch `work/toko-utara-audit` pada commit `2fb72b1668adcd321a6108cd63648cc1382d7c4c`. Ekstrak isi ZIP ke folder root proyek dan izinkan file dengan nama sama ditimpa.

## Perbaikan yang disertakan

1. Pembayaran tunai yang lebih besar dari total penjualan sekarang diterima. Contoh: total Rp10.000, uang diterima Rp100.000, pembayaran yang dibukukan Rp10.000, kembalian Rp90.000, sisa tagihan Rp0.
2. Pembayaran non-tunai yang melebihi total tetap ditolak.
3. Total penjualan pada jalur POS dan penjualan biasa dihitung di backend dari keranjang, bukan mempercayai `total_amount` dari browser. POS tetap mengunci data produk dan memeriksa stok.
4. Kembalian disimpan pada kolom `sales.change_amount` dan ditampilkan pada struk POS/nota. Migration menambahkan kolom dengan nilai default 0, sehingga transaksi lama tetap terbaca.
5. Default currency diarahkan ke Indonesian Rupiah (IDR), simbol `Rp`, pemisah ribuan titik dan desimal koma. Helper format menampilkan Rupiah tanpa angka pecahan. Seeder dibuat idempotent dan tidak lagi menanam USD sebagai mata uang awal.
6. Locale dan timezone aplikasi diarahkan ke `id` dan `Asia/Jakarta`. `.env.example` hanya contoh; file `.env` lokal tidak ditimpa.
7. Aksi Livewire untuk mengubah harga produk sekarang memeriksa permission `edit_product_prices` di server, tidak hanya menyembunyikan tombol pada tampilan.
8. Ditambahkan unit test untuk aturan alokasi pembayaran dan kembalian.

## Cara menerapkan

1. Buat backup database dan salinan folder proyek terlebih dahulu.
2. Ekstrak seluruh isi ZIP ke root proyek Laravel (folder yang berisi `artisan`, `app`, `Modules`, `config`, dan `database`). Pilih **Replace/Overwrite** saat diminta.
3. Buka terminal VS Code di root proyek, lalu jalankan:

```bash
php artisan migrate
php artisan optimize:clear
php artisan test --filter=SalePaymentCalculatorTest
```

Tidak perlu menjalankan `db:seed` untuk mengaktifkan IDR; migration baru akan membuat/menggunakan currency IDR dan mengatur IDR sebagai currency default. Jangan menjalankan `migrate:fresh` karena perintah tersebut menghapus seluruh tabel.

## Catatan penting

- Nilai uang pada tabel transaksi lama disimpan dengan konvensi dikali 100. Patch mempertahankan konvensi tersebut agar data historis tidak perlu dikonversi. Nilai `change_amount` juga disimpan dengan konvensi yang sama.
- Pastikan file `.env` yang sudah ada tetap dipakai. `.env.example` bukan file konfigurasi aktif. Jika `APP_TIMEZONE` atau `APP_LOCALE` sudah didefinisikan di `.env`, nilainya mengesampingkan default `config/app.php`; atur menjadi `Asia/Jakarta` dan `id` bila perlu.
- ZIP ini mengatasi alur pembayaran penjualan, default/format Rupiah, dan celah permission perubahan harga yang terkait. Ini **bukan** perbaikan seluruh temuan audit sebelumnya. Isu terpisah pada laporan HPP/laba-rugi, workflow pembayaran pembelian, laporan stok historis, dan nomor referensi adjustment masih memerlukan patch tersendiri.
- Pemeriksaan yang dilakukan dari sini bersifat source-level dan pemeriksaan sintaks PHP. Aplikasi tidak dijalankan terhadap database lokal, sehingga jalankan migration dan test pada salinan proyek/database terlebih dahulu. File Blade juga perlu diperiksa melalui browser setelah aplikasi dijalankan.
