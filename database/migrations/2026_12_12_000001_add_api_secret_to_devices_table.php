<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            if (!Schema::hasColumn('devices', 'api_secret')) {
                $table->string('api_secret', 64)->nullable()->unique()->after('pin_code');
            }
        });

        // Isi api_secret untuk perangkat yang sudah ada
        $devices = DB::table('devices')->whereNull('api_secret')->get(['id']);
        foreach ($devices as $device) {
            DB::table('devices')
                ->where('id', $device->id)
                ->update(['api_secret' => bin2hex(random_bytes(32))]);
        }
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            if (Schema::hasColumn('devices', 'api_secret')) {
                $table->dropColumn('api_secret');
            }
        });
    }
};
