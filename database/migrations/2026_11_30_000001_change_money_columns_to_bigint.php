<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Semua nilai uang disimpan dalam satuan sen (rupiah * 100).
     * INT 32-bit hanya menampung sampai +-Rp 21,4 juta, jadi diperlebar ke BIGINT.
     * Format: tabel => [kolom => default (null = tanpa default)]
     */
    private array $columns = [
        'products' => ['product_cost' => null, 'product_price' => null],
        'sales' => [
            'tax_amount' => 0, 'discount_amount' => 0, 'shipping_amount' => 0,
            'total_amount' => null, 'paid_amount' => null, 'due_amount' => null,
        ],
        'purchases' => [
            'tax_amount' => 0, 'discount_amount' => 0, 'shipping_amount' => 0,
            'total_amount' => null, 'paid_amount' => null, 'due_amount' => null,
        ],
        'sale_returns' => [
            'tax_amount' => 0, 'discount_amount' => 0, 'shipping_amount' => 0,
            'total_amount' => null, 'paid_amount' => null, 'due_amount' => null,
        ],
        'purchase_returns' => [
            'tax_amount' => 0, 'discount_amount' => 0, 'shipping_amount' => 0,
            'total_amount' => null, 'paid_amount' => null, 'due_amount' => null,
        ],
        'quotations' => [
            'tax_amount' => 0, 'discount_amount' => 0, 'shipping_amount' => 0,
            'total_amount' => null,
        ],
        'sale_details' => [
            'price' => null, 'unit_price' => null, 'sub_total' => null,
            'product_discount_amount' => null, 'product_tax_amount' => null,
        ],
        'purchase_details' => [
            'price' => null, 'unit_price' => null, 'sub_total' => null,
            'product_discount_amount' => null, 'product_tax_amount' => null,
        ],
        'sale_return_details' => [
            'price' => null, 'unit_price' => null, 'sub_total' => null,
            'product_discount_amount' => null, 'product_tax_amount' => null,
        ],
        'purchase_return_details' => [
            'price' => null, 'unit_price' => null, 'sub_total' => null,
            'product_discount_amount' => null, 'product_tax_amount' => null,
        ],
        'quotation_details' => [
            'price' => null, 'unit_price' => null, 'sub_total' => null,
            'product_discount_amount' => null, 'product_tax_amount' => null,
        ],
        'sale_payments' => ['amount' => null],
        'purchase_payments' => ['amount' => null],
        'sale_return_payments' => ['amount' => null],
        'purchase_return_payments' => ['amount' => null],
        'expenses' => ['amount' => null],
    ];

    public function up(): void
    {
        // SQLite (jika dipakai untuk test) sudah memakai integer 64-bit.
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach ($this->columns as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column => $default) {
                if (!Schema::hasColumn($table, $column)) {
                    continue;
                }

                $definition = $default === null
                    ? 'BIGINT NOT NULL'
                    : 'BIGINT NOT NULL DEFAULT ' . (int) $default;

                DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$definition}");
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: mengembalikan ke INT dapat memotong data uang
        // yang sudah melebihi batas 32-bit.
    }
};