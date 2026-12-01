<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            if (!Schema::hasColumn('purchases', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchases', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchases', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'completed_by')) {
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchases', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'cancelled_by')) {
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchases', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (!Schema::hasColumn('purchases', 'cancel_reason')) {
                $table->text('cancel_reason')->nullable();
            }
        });

        Schema::table('purchase_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_payments', 'status')) {
                $table->string('status', 20)->default('Active')->index();
            }
        });

        // Status lama "Ordered" setara dengan "Approved" pada alur baru.
        DB::table('purchases')->where('status', 'Ordered')->update(['status' => 'Approved']);

        // Pembelian lama yang sudah Completed: isi completed_at agar riwayat konsisten.
        DB::table('purchases')
            ->where('status', 'Completed')
            ->whereNull('completed_at')
            ->update(['completed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('purchase_payments', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_payments', 'status')) {
                $table->dropColumn('status');
            }
        });

        Schema::table('purchases', function (Blueprint $table) {
            foreach (['created_by', 'approved_by', 'completed_by', 'cancelled_by'] as $fk) {
                if (Schema::hasColumn('purchases', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach (['approved_at', 'completed_at', 'cancelled_at', 'cancel_reason'] as $column) {
                if (Schema::hasColumn('purchases', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
