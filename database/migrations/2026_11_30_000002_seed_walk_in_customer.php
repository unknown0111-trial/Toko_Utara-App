<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAME = 'Pelanggan Umum';

    public function up(): void
    {
        if (DB::table('customers')->where('customer_name', self::NAME)->exists()) {
            return;
        }

        DB::table('customers')->insert([
            'customer_name'  => self::NAME,
            'customer_email' => 'pelanggan.umum@tokoutara.local',
            'customer_phone' => '-',
            'city'           => '-',
            'country'        => 'Indonesia',
            'address'        => '-',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function down(): void
    {
        $id = DB::table('customers')->where('customer_name', self::NAME)->value('id');

        // Jangan hapus jika sudah dipakai transaksi.
        if ($id && DB::table('sales')->where('customer_id', $id)->doesntExist()) {
            DB::table('customers')->where('id', $id)->delete();
        }
    }
};