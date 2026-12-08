<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('monitoring_bibit', function (Blueprint $table) {
            if (!Schema::hasColumn('monitoring_bibit', 'jumlah_daun')) {
                $table->integer('jumlah_daun')->nullable()->after('tinggi_cm');
            }
        });
    }

    public function down(): void
    {
        Schema::table('monitoring_bibit', function (Blueprint $table) {
            if (Schema::hasColumn('monitoring_bibit', 'jumlah_daun')) {
                $table->dropColumn('jumlah_daun');
            }
        });
    }
};
