<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Basis data modul chatbot (Bab 3.3.3, Tabel 3.3 - 3.9).
 *
 * Pemetaan nama ke laporan:
 *   pengguna              -> tabel `users` sistem utama (identitas & role dari sesi autentikasi; tidak diduplikasi)
 *   percakapan            -> chatbot_percakapan
 *   pesan                 -> chatbot_pesan
 *   intent                -> chatbot_intent
 *   dataset_pertanyaan    -> chatbot_dataset_pertanyaan
 *   knowledge_base        -> chatbot_knowledge_base
 *   intent_api_mapping    -> chatbot_intent_api_mapping
 * Prefix `chatbot_` mencegah bentrok dengan tabel modul lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_intent', function (Blueprint $t) {
            $t->id('id_intent');
            $t->string('nama_intent', 50)->unique();
            $t->text('deskripsi')->nullable();
            $t->timestamps();
        });

        Schema::create('chatbot_dataset_pertanyaan', function (Blueprint $t) {
            $t->id('id_dataset');
            $t->unsignedBigInteger('id_intent');
            $t->text('teks_pertanyaan');
            $t->char('teks_hash', 64)->unique();          // sha256 teks ternormalisasi: cegah duplikat
            $t->string('sumber_modul', 50)->nullable();
            $t->enum('status_validasi', ['belum', 'tervalidasi'])->default('belum');
            $t->timestamps();
            $t->foreign('id_intent')->references('id_intent')->on('chatbot_intent')->cascadeOnDelete();
            $t->index(['id_intent', 'status_validasi']);
        });

        Schema::create('chatbot_knowledge_base', function (Blueprint $t) {
            $t->id('id_kb');
            $t->unsignedBigInteger('id_intent')->unique();   // satu jawaban statis per intent
            $t->text('jawaban');
            $t->string('sumber_referensi', 100);
            $t->timestamps();
            $t->foreign('id_intent')->references('id_intent')->on('chatbot_intent')->cascadeOnDelete();
        });

        Schema::create('chatbot_intent_api_mapping', function (Blueprint $t) {
            $t->id('id_mapping');
            $t->unsignedBigInteger('id_intent')->unique();   // maksimal satu endpoint per intent
            $t->string('sumber_data', 50);
            $t->string('endpoint', 255);
            $t->timestamps();
            $t->foreign('id_intent')->references('id_intent')->on('chatbot_intent')->cascadeOnDelete();
        });

        Schema::create('chatbot_percakapan', function (Blueprint $t) {
            $t->id('id_percakapan');
            $t->unsignedBigInteger('id_pengguna');
            $t->dateTime('waktu_mulai')->useCurrent();
            $t->enum('status', ['aktif', 'selesai'])->default('aktif');
            $t->foreign('id_pengguna')->references('id')->on('users')->cascadeOnDelete();
            $t->index(['id_pengguna', 'status']);
        });

        Schema::create('chatbot_pesan', function (Blueprint $t) {
            $t->id('id_pesan');
            $t->unsignedBigInteger('id_percakapan');
            $t->unsignedBigInteger('id_intent')->nullable();  // NULL bila fallback
            $t->text('teks_pertanyaan');
            $t->text('teks_jawaban');
            $t->float('confidence')->nullable();
            $t->dateTime('timestamp')->useCurrent();
            $t->foreign('id_percakapan')->references('id_percakapan')->on('chatbot_percakapan')->cascadeOnDelete();
            $t->foreign('id_intent')->references('id_intent')->on('chatbot_intent')->nullOnDelete();
            $t->index(['id_percakapan', 'timestamp']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_pesan');
        Schema::dropIfExists('chatbot_percakapan');
        Schema::dropIfExists('chatbot_intent_api_mapping');
        Schema::dropIfExists('chatbot_knowledge_base');
        Schema::dropIfExists('chatbot_dataset_pertanyaan');
        Schema::dropIfExists('chatbot_intent');
    }
};
