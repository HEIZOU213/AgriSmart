<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Rapikan jika ada data ganda per bibit_id sebelum memasang aturan 1 bibit = 1 kondisi pertumbuhan
        $duplicates = DB::table('monitoring_bibit')
            ->select('bibit_id')
            ->groupBy('bibit_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('bibit_id');

        foreach ($duplicates as $bibitId) {
            $keepId = DB::table('monitoring_bibit')
                ->where('bibit_id', $bibitId)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->value('id');

            if ($keepId) {
                DB::table('monitoring_bibit')
                    ->where('bibit_id', $bibitId)
                    ->where('id', '!=', $keepId)
                    ->delete();
            }
        }

        Schema::table('monitoring_bibit', function (Blueprint $table) {
            $table->unique('bibit_id', 'monitoring_bibit_bibit_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('monitoring_bibit', function (Blueprint $table) {
            $table->dropUnique('monitoring_bibit_bibit_id_unique');
        });
    }
};
