<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['sales', 'purchases'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            // 1) Rapikan referensi ganda yang mungkin sudah ada, agar indeks UNIQUE bisa dibuat.
            $duplicates = DB::table($table)
                ->select('reference')
                ->groupBy('reference')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('reference');

            foreach ($duplicates as $reference) {
                $ids = DB::table($table)->where('reference', $reference)->orderBy('id')->pluck('id');

                foreach ($ids->slice(1) as $id) {
                    DB::table($table)->where('id', $id)->update(['reference' => $reference . '-D' . $id]);
                }
            }

            // 2) Tambahkan indeks UNIQUE jika belum ada.
            if (!$this->hasUniqueIndex($table)) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->unique('reference');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if ($this->hasUniqueIndex($table)) {
                Schema::table($table, function (Blueprint $blueprint) use ($table) {
                    $blueprint->dropUnique($table . '_reference_unique');
                });
            }
        }
    }

    private function hasUniqueIndex(string $table): bool
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return false;
        }

        $name = $table . '_reference_unique';

        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::raw('DATABASE()'))
            ->where('table_name', $table)
            ->where('index_name', $name)
            ->exists();
    }
};
