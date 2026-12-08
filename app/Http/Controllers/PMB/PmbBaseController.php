<?php

namespace App\Http\Controllers\PMB;

use App\Http\Controllers\Controller;
use App\Models\PengadaanBibit;
use Illuminate\Support\Facades\Auth;

abstract class PmbBaseController extends Controller
{
    protected function menuItems(): array
    {
        return [
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
                'label' => 'Dashboard',
                'route' => 'portal.pembibitan.dashboard',
                'match' => 'portal.pembibitan.dashboard',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>',
                'label' => 'Data Bibit',
                'route' => 'portal.pembibitan.bibit.index',
                'match' => 'portal.pembibitan.bibit.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                'label' => 'Pengadaan Bibit',
                'route' => 'portal.pembibitan.pengadaan.index',
                'match' => 'portal.pembibitan.pengadaan.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z"/></svg>',
                'label' => 'Hasil Okulasi',
                'route' => 'portal.pembibitan.okulasi.index',
                'match' => 'portal.pembibitan.okulasi.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
                'label' => 'Kondisi Pertumbuhan',
                'route' => 'portal.pembibitan.monitoring.index',
                'match' => 'portal.pembibitan.monitoring.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
                'label' => 'Jadwal Perawatan',
                'route' => 'portal.pembibitan.jadwal.index',
                'match' => 'portal.pembibitan.jadwal.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                'label' => 'Riwayat Perkembangan',
                'route' => 'portal.pembibitan.riwayat.index',
                'match' => 'portal.pembibitan.riwayat.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>',
                'label' => 'Katalog Daun',
                'route' => 'portal.pembibitan.katalog.index',
                'match' => 'portal.pembibitan.katalog.*',
            ],
            [
                'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                'label' => 'Laporan Pembibitan',
                'route' => 'portal.pembibitan.laporan',
                'match' => 'portal.pembibitan.laporan',
            ],
        ];
    }

    public function getStandardVarietas(): array
    {
        return [
            'Musang King (D197)',
            'Duri Hitam / Ochee (D200)',
            'Blackthorn',
            'Bawor',
            'Super Tembaga',
            'Tembaga',
            'Montong',
            'Masmuar (D168)',
            'Namlung / Cumasi',
            'Petruk Jepara',
        ];
    }

    public function getStandardSuppliers(): array
    {
        $defaults = [
            'PT Benih Unggul Nusantara',
            'Balai Benih Tanaman Hortikultura (BBTH)',
            'Sentra Bibit Durian Majalengka',
            'Penangkar Bibit Durian Banyumas',
            'Balitbu Tropika Solok',
            'Sertifikasi Penangkar Jawa Timur',
            'CV Tani Makmur Sejahtera',
            'Penangkar Bibit Lokal Mandiri',
        ];
        $existing = PengadaanBibit::where('user_id', Auth::id())->pluck('nama_supplier')->filter()->unique()->toArray();
        return array_values(array_unique(array_merge($defaults, $existing)));
    }

    public function getStandardAsalBenih(): array
    {
        return [
            'Okulasi Mata Tempel Bersertifikat',
            'Sambung Pucuk (Top Grafting) Resmi',
            'Sertifikasi Penangkar Resmi BBTH',
            'Kultur Jaringan Terverifikasi',
            'Indukan Pohon Juara Kontes',
            'Semai Biji Pilihan (Rootstock)',
        ];
    }
}
