<?php

namespace Database\Seeders;

// Impor semua Model dan Facade yang kita butuhkan
use App\Models\User;
use App\Models\KategoriEdukasi;
use App\Models\KategoriProduk;
use App\Models\KontenEdukasi;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            KatalogDaunSeeder::class,
            SkripsiPembibitanSeeder::class,
        ]);
    }
}