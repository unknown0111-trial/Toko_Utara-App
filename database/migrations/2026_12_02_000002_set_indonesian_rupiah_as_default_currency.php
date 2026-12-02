<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('currencies')) {
            return;
        }

        $now = now();
        $currency = DB::table('currencies')->where('code', 'IDR')->first();
        $values = [
            'currency_name' => 'Indonesian Rupiah',
            'code' => 'IDR',
            'symbol' => 'Rp',
            'thousand_separator' => '.',
            'decimal_separator' => ',',
            'exchange_rate' => 1,
            'updated_at' => $now,
        ];

        if ($currency) {
            DB::table('currencies')->where('id', $currency->id)->update($values);
            $currencyId = $currency->id;
        } else {
            $values['created_at'] = $now;
            $currencyId = DB::table('currencies')->insertGetId($values);
        }

        if (Schema::hasTable('settings')) {
            DB::table('settings')->update([
                'default_currency_id' => $currencyId,
                'default_currency_position' => 'prefix',
                'updated_at' => $now,
            ]);
        }

        Cache::forget('settings');
    }

    public function down(): void
    {
        // Tidak mengembalikan USD secara otomatis agar data dan pilihan mata uang toko aman.
    }
};
