<?php

namespace Database\Seeders;

use App\Models\KatalogDaun;
use Illuminate\Database\Seeder;

class KatalogDaunSeeder extends Seeder
{
    public function run(): void
    {
        $varietas = [
            [
                'nama_varietas' => 'Musang King (D197)',
                'kode_varietas' => 'D197',
                'bentuk_daun'   => 'Memanjang (Oblong-Lanceolate) agak ramping',
                'ujung_daun'    => 'Meruncing tajam (Acuminate) sedikit melengkung',
                'pangkal_daun'  => 'Runcing hingga tumpul simetris',
                'tepi_daun'     => 'Rata dan sedikit bergelombang halus',
                'warna_daun'    => 'Hijau tua mengkilap di atas, keperakan/tembaga pucat di bawah',
                'ukuran_daun'   => 'Panjang 12–18 cm, Lebar 4–6 cm',
                'ciri_khas'     => 'Tulang daun sekunder tersusun rapat dan agak mendatar; permukaan daun atas licin mengkilap dengan helai daun cenderung tipis lentur. Varietas unggulan utama di HS Farm & Durian Wak Don Bengkalis.',
            ],
            [
                'nama_varietas' => 'Bawor',
                'kode_varietas' => 'BWR',
                'bentuk_daun'   => 'Lonjong melebar (Elliptic-Oblong) relatif besar',
                'ujung_daun'    => 'Meruncing pendek',
                'pangkal_daun'  => 'Membulat (Obtuse)',
                'tepi_daun'     => 'Rata tegas',
                'warna_daun'    => 'Hijau pekat di permukaan atas, cokelat keemasan/keperakan di bawah',
                'ukuran_daun'   => 'Panjang 15–22 cm, Lebar 5,5–8 cm',
                'ciri_khas'     => 'Helai daun lebih tebal dan kokoh dibanding Musang King; pertulangan daun menonjol di bagian bawah. Sering dibudidayakan dengan kaki ganda untuk pertumbuhan cepat.',
            ],
            [
                'nama_varietas' => 'Blackthorn / Duri Hitam (D200)',
                'kode_varietas' => 'D200',
                'bentuk_daun'   => 'Oval-memanjang dengan proporsi seimbang',
                'ujung_daun'    => 'Meruncing panjang dan sedikit menunduk',
                'pangkal_daun'  => 'Tumpul membulat',
                'tepi_daun'     => 'Rata dengan lekukan halus di bagian tengah',
                'warna_daun'    => 'Hijau gelap mengkilap di atas, cokelat tembaga kusam di bawah',
                'ukuran_daun'   => 'Panjang 13–17 cm, Lebar 4,5–6,5 cm',
                'ciri_khas'     => 'Daun muda berwarna hijau kekuningan cerah sebelum menua menjadi hijau tua; percabangan tunas cenderung mendatar dan lebat.',
            ],
            [
                'nama_varietas' => 'Super Tembaga',
                'kode_varietas' => 'STB',
                'bentuk_daun'   => 'Lonjong simetris (Elliptic)',
                'ujung_daun'    => 'Meruncing sedang',
                'pangkal_daun'  => 'Membulat agak menyempit',
                'tepi_daun'     => 'Rata',
                'warna_daun'    => 'Hijau tua cerah di atas, cokelat tembaga jelas di bawah',
                'ukuran_daun'   => 'Panjang 14–19 cm, Lebar 5–7 cm',
                'ciri_khas'     => 'Lapisan sisik cokelat kemerahan (tembaga) di permukaan bawah daun sangat kontras terutama saat terkena sinar matahari.',
            ],
            [
                'nama_varietas' => 'Tembaga (Lokal Unggul)',
                'kode_varietas' => 'TMB',
                'bentuk_daun'   => 'Jorong hingga memanjang agak sempit',
                'ujung_daun'    => 'Meruncing lancip',
                'pangkal_daun'  => 'Runcing hingga tumpul',
                'tepi_daun'     => 'Rata',
                'warna_daun'    => 'Hijau sedang di atas, tembaga kecokelatan di bagian bawah',
                'ukuran_daun'   => 'Panjang 12–16 cm, Lebar 4–5,5 cm',
                'ciri_khas'     => 'Memiliki aroma getah daun khas saat diremas; adaptif pada tanah gambut/mineral di wilayah pesisir Kabupaten Bengkalis.',
            ],
            [
                'nama_varietas' => 'Montong',
                'kode_varietas' => 'D159',
                'bentuk_daun'   => 'Lebar memanjang (Broad Oblong)',
                'ujung_daun'    => 'Meruncing tumpul',
                'pangkal_daun'  => 'Membulat lebar',
                'tepi_daun'     => 'Rata dan datar',
                'warna_daun'    => 'Hijau muda hingga hijau sedang di atas, keperakan kekuningan di bawah',
                'ukuran_daun'   => 'Panjang 16–23 cm, Lebar 6–8,5 cm',
                'ciri_khas'     => 'Ukuran daun cenderung paling lebar di antara varietas populer, jarak antar daun pada ranting sedikit lebih renggang.',
            ],
            [
                'nama_varietas' => 'Masmuar (D168)',
                'kode_varietas' => 'D168',
                'bentuk_daun'   => 'Lanset memanjang agak melengkung ke dalam (berbentuk perahu)',
                'ujung_daun'    => 'Meruncing panjang',
                'pangkal_daun'  => 'Runcing',
                'tepi_daun'     => 'Sedikit menggulung ke atas',
                'warna_daun'    => 'Hijau segar mengkilap di atas, cokelat keperakan di bawah',
                'ukuran_daun'   => 'Panjang 13–18 cm, Lebar 4,2–5,8 cm',
                'ciri_khas'     => 'Helai daun tampak sedikit melipat di ibu tulang daun (V-shape), warna daun bagian atas terlihat lebih cerah dengan urat daun jelas.',
            ],
        ];

        foreach ($varietas as $item) {
            KatalogDaun::updateOrCreate(
                ['nama_varietas' => $item['nama_varietas']],
                $item
            );
        }
    }
}
