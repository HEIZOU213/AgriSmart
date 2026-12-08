<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hasil_okulasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bibit_id')->constrained('bibit')->cascadeOnDelete();
            $table->date('tanggal_okulasi');
            $table->string('batang_bawah', 150);
            $table->string('batang_atas', 150);
            $table->string('status_okulasi', 30)->default('proses');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['bibit_id', 'tanggal_okulasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_okulasi');
    }
};
