<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        // Hanya mengganti nilai bawaan template; jika Owner sudah mengubahnya, dibiarkan.
        DB::table('settings')
            ->where('company_name', 'Triangle POS')
            ->update(['company_name' => 'Toko Utara']);

        DB::table('settings')
            ->where('footer_text', 'like', '%Triangle%')
            ->update(['footer_text' => 'Toko Utara']);
    }

    public function down(): void
    {
        // Sengaja kosong: nama toko diatur lewat halaman Pengaturan Sistem.
    }
};
