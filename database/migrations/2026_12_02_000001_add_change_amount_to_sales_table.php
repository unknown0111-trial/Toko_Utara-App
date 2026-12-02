<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales') && !Schema::hasColumn('sales', 'change_amount')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->unsignedBigInteger('change_amount')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'change_amount')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('change_amount');
            });
        }
    }
};
