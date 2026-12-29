<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelompok variasi pertanyaan untuk StratifiedGroupKFold.
 * Dataset Dev2 asli: 2.407 in-domain, 722 kelompok unik (kolom `kelompok`
 * pada chatbot/ml/data/dataset_latih.csv). Aditif; baris lama diisi dari
 * CSV penelitian lewat seeder/payload, pertanyaan baru ditentukan admin
 * atau turunan hash teks (lihat ChatbotPelatihanService::kelompokBaris).
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('chatbot_dataset_pertanyaan', 'kelompok')) {
            Schema::table('chatbot_dataset_pertanyaan', function (Blueprint $t) {
                $t->string('kelompok', 64)->nullable()->index()->after('status_validasi');
            });
        }
    }
    public function down(): void
    {
        if (Schema::hasColumn('chatbot_dataset_pertanyaan', 'kelompok')) {
            Schema::table('chatbot_dataset_pertanyaan', fn (Blueprint $t) => $t->dropColumn('kelompok'));
        }
    }
};
