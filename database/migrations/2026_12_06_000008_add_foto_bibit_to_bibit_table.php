<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bibit', function (Blueprint $table) {
            if (!Schema::hasColumn('bibit', 'foto_bibit')) {
                $table->string('foto_bibit', 255)->nullable()->after('catatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bibit', function (Blueprint $table) {
            if (Schema::hasColumn('bibit', 'foto_bibit')) {
                $table->dropColumn('foto_bibit');
            }
        });
    }
};
