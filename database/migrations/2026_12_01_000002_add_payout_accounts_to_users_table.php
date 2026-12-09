<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'nama_bank')) {
                    $table->string('nama_bank', 80)->nullable()->after('alamat');
                }
                if (!Schema::hasColumn('users', 'no_rekening')) {
                    $table->string('no_rekening', 50)->nullable()->after('nama_bank');
                }
                if (!Schema::hasColumn('users', 'atas_nama_rekening')) {
                    $table->string('atas_nama_rekening', 120)->nullable()->after('no_rekening');
                }
                if (!Schema::hasColumn('users', 'no_dana')) {
                    $table->string('no_dana', 25)->nullable()->after('atas_nama_rekening');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['nama_bank', 'no_rekening', 'atas_nama_rekening', 'no_dana'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
