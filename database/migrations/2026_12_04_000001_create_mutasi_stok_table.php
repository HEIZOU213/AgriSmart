<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mutasi_stok')) {
            Schema::create('mutasi_stok', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('produk_id')->nullable()->index();
                $table->string('product_name');
                $table->string('satuan', 32)->default('KG');
                $table->enum('type', ['in', 'out']);
                $table->integer('quantity');
                $table->integer('stok_sebelum')->nullable();
                $table->integer('stok_sesudah')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
