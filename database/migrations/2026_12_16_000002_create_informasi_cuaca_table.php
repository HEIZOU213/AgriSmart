<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informasi_cuaca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lahan_id')->nullable()->constrained('lahan')->nullOnDelete();
            $table->date('tanggal');
            $table->decimal('suhu', 5, 2);
            $table->string('kondisi_cuaca', 100);
            $table->unsignedTinyInteger('kelembaban')->nullable();
            $table->decimal('kecepatan_angin', 5, 2)->nullable();
            $table->string('sumber', 50)->default('manual');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'tanggal'], 'idx_cuaca_user_tanggal');
            $table->index(['lahan_id', 'tanggal'], 'idx_cuaca_lahan_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('informasi_cuaca');
    }
};
