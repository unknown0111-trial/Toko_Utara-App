<?php

namespace Modules\Product\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Product\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\Setting\Entities\Unit;

class ProductDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Piece', 'short_name' => 'PCS'],
            ['name' => 'Pack', 'short_name' => 'PAK'],
            ['name' => 'Bottle', 'short_name' => 'BTL'],
            ['name' => 'Can', 'short_name' => 'KLG'],
            ['name' => 'Box', 'short_name' => 'DUS'],
            ['name' => 'Kilogram', 'short_name' => 'KG'],
            ['name' => 'Gram', 'short_name' => 'GR'],
            ['name' => 'Liter', 'short_name' => 'LTR'],
            ['name' => 'Sachet', 'short_name' => 'SCT'],
            ['name' => 'Roll', 'short_name' => 'ROL'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['short_name' => $unit['short_name']],
                [
                    'name' => $unit['name'],
                    'operator' => '*',
                    'operation_value' => 1,
                ]
            );
        }

        $categories = [
            'CAT-001' => 'Beras dan Sembako',
            'CAT-002' => 'Minyak dan Bumbu',
            'CAT-003' => 'Makanan Instan',
            'CAT-004' => 'Makanan Ringan',
            'CAT-005' => 'Minuman',
            'CAT-006' => 'Susu dan Produk Olahan',
            'CAT-007' => 'Perawatan Tubuh',
            'CAT-008' => 'Kebersihan Rumah',
            'CAT-009' => 'Kebutuhan Rumah Tangga',
            'CAT-010' => 'Rokok dan Produk Lainnya',
        ];

        $categoryIds = [];

        foreach ($categories as $code => $name) {
            $category = Category::updateOrCreate(
                ['category_code' => $code],
                ['category_name' => $name]
            );

            $categoryIds[$name] = $category->id;
        }

        // Harga dalam Rupiah. Model Product mengubahnya menjadi satuan x100.
        $products = [
            ['Beras Ramos 5 Kg', 'BRG-001', 'Beras dan Sembako', 'PCS', 65000, 72000, 30, 5],
            ['Beras Premium 5 Kg', 'BRG-002', 'Beras dan Sembako', 'PCS', 68000, 75000, 25, 5],
            ['Gula Pasir 1 Kg', 'BRG-003', 'Beras dan Sembako', 'PCS', 15500, 18000, 40, 10],
            ['Tepung Terigu 1 Kg', 'BRG-004', 'Beras dan Sembako', 'PCS', 11000, 13000, 30, 5],
            ['Garam Dapur 500 Gr', 'BRG-005', 'Beras dan Sembako', 'PCS', 3000, 4500, 50, 10],

            ['Minyak Goreng 1 L', 'BRG-006', 'Minyak dan Bumbu', 'BTL', 16000, 19000, 40, 10],
            ['Minyak Goreng 2 L', 'BRG-007', 'Minyak dan Bumbu', 'BTL', 31000, 35000, 25, 5],
            ['Kecap Manis 135 Ml', 'BRG-008', 'Minyak dan Bumbu', 'BTL', 6500, 8500, 30, 5],
            ['Saus Sambal 135 Ml', 'BRG-009', 'Minyak dan Bumbu', 'BTL', 7000, 9000, 25, 5],
            ['Kecap Asin 150 Ml', 'BRG-010', 'Minyak dan Bumbu', 'BTL', 7500, 10000, 15, 5],
            ['Bumbu Kaldu Sachet', 'BRG-011', 'Minyak dan Bumbu', 'SCT', 500, 1000, 100, 20],

            ['Mi Instan Goreng', 'BRG-012', 'Makanan Instan', 'PCS', 2800, 3500, 100, 20],
            ['Mi Instan Kuah Ayam', 'BRG-013', 'Makanan Instan', 'PCS', 2700, 3500, 100, 20],
            ['Mi Instan Kuah Soto', 'BRG-014', 'Makanan Instan', 'PCS', 2700, 3500, 80, 20],
            ['Bihun Instan', 'BRG-015', 'Makanan Instan', 'PCS', 3000, 4000, 40, 10],

            ['Keripik Kentang', 'BRG-016', 'Makanan Ringan', 'PCS', 8000, 10000, 25, 5],
            ['Biskuit Cokelat', 'BRG-017', 'Makanan Ringan', 'PCS', 6500, 8500, 30, 5],
            ['Wafer Cokelat', 'BRG-018', 'Makanan Ringan', 'PCS', 4500, 6000, 35, 5],
            ['Permen Mint', 'BRG-019', 'Makanan Ringan', 'PCS', 3000, 5000, 40, 10],
            ['Kacang Panggang', 'BRG-020', 'Makanan Ringan', 'PCS', 7000, 9000, 20, 5],

            ['Air Mineral 600 Ml', 'BRG-021', 'Minuman', 'BTL', 2500, 3500, 100, 20],
            ['Air Mineral 1,5 L', 'BRG-022', 'Minuman', 'BTL', 4000, 5500, 50, 10],
            ['Teh Botol 350 Ml', 'BRG-023', 'Minuman', 'BTL', 4000, 5500, 40, 10],
            ['Minuman Jeruk 350 Ml', 'BRG-024', 'Minuman', 'BTL', 3500, 5000, 40, 10],
            ['Kopi Kaleng 240 Ml', 'BRG-025', 'Minuman', 'KLG', 7000, 9000, 25, 5],

            ['Susu UHT 250 Ml', 'BRG-026', 'Susu dan Produk Olahan', 'PCS', 5000, 6500, 30, 5],
            ['Susu Kental Manis', 'BRG-027', 'Susu dan Produk Olahan', 'KLG', 9500, 12000, 25, 5],
            ['Susu Bubuk Sachet', 'BRG-028', 'Susu dan Produk Olahan', 'SCT', 2500, 3500, 40, 10],

            ['Sabun Mandi Batang', 'BRG-029', 'Perawatan Tubuh', 'PCS', 3500, 5000, 40, 10],
            ['Sampo Sachet', 'BRG-030', 'Perawatan Tubuh', 'SCT', 500, 1000, 100, 20],
            ['Pasta Gigi 120 Gr', 'BRG-031', 'Perawatan Tubuh', 'PCS', 10000, 13000, 25, 5],
            ['Sikat Gigi', 'BRG-032', 'Perawatan Tubuh', 'PCS', 4000, 6000, 25, 5],

            ['Deterjen Bubuk 800 Gr', 'BRG-033', 'Kebersihan Rumah', 'PCS', 13000, 16000, 25, 5],
            ['Sabun Cuci Piring 400 Ml', 'BRG-034', 'Kebersihan Rumah', 'BTL', 7000, 9000, 30, 5],
            ['Pembersih Lantai 800 Ml', 'BRG-035', 'Kebersihan Rumah', 'BTL', 12000, 15000, 20, 5],
            ['Pewangi Pakaian Sachet', 'BRG-036', 'Kebersihan Rumah', 'SCT', 1000, 1500, 50, 10],

            ['Tisu Wajah', 'BRG-037', 'Kebutuhan Rumah Tangga', 'PCS', 7000, 9000, 30, 5],
            ['Kantong Plastik', 'BRG-038', 'Kebutuhan Rumah Tangga', 'PAK', 5000, 7000, 30, 5],
            ['Baterai AA Isi 2', 'BRG-039', 'Kebutuhan Rumah Tangga', 'PAK', 7000, 10000, 20, 5],
            ['Korek Api Gas', 'BRG-040', 'Kebutuhan Rumah Tangga', 'PCS', 5000, 7000, 20, 5],
        ];

        foreach ($products as $item) {
            Product::updateOrCreate(
                ['product_code' => $item[1]],
                [
                    'category_id' => $categoryIds[$item[2]],
                    'product_name' => $item[0],
                    'product_unit' => $item[3],
                    'product_cost' => $item[4],
                    'product_price' => $item[5],
                    'product_quantity' => $item[6],
                    'product_stock_alert' => $item[7],
                    'product_order_tax' => 0,
                    'product_tax_type' => 0,
                    'product_note' => 'Data awal demo Toko Utara',
                ]
            );
        }
    }
}
