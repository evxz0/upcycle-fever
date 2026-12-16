<?php

namespace Database\Seeders;

use App\Models\EcoTrend;
use Illuminate\Database\Seeder;

class EcoTrendSeeder extends Seeder
{
    public function run(): void
    {
        $trends = [
            [
                'title'                    => 'Gerakan Bebas Plastik Mingguan!',
                'description'              => 'Lonjakan limbah botol plastik PET di perkotaan mendorong warga mencari produk upcycle berbahan plastik. Semua pesanan berbahan Plastik mendapat bonus koin & skor 2x lipat!',
                'target_material_category' => 'Plastik',
                'multiplier'               => 2.00,
                'is_active'                => true,
            ],
            [
                'title'                    => 'Demam Paket E-Commerce: Selamatkan Karton!',
                'description'              => 'Tumpukan kardus bekas pengiriman online meningkat pesat minggu ini. Ubah limbah Kertas/Karton menjadi organizer estetik untuk meraih bonus 1.5x lipat!',
                'target_material_category' => 'Kertas/Karton',
                'multiplier'               => 1.50,
                'is_active'                => false,
            ],
            [
                'title'                    => 'Kampanye Zero-Waste Logam & Kaleng',
                'description'              => 'Daur ulang aluminium menghemat hingga 95% energi produksi baru. Pelanggan memburu kerajinan berbahan Logam dengan bonus 2x lipat!',
                'target_material_category' => 'Logam',
                'multiplier'               => 2.00,
                'is_active'                => false,
            ],
            [
                'title'                    => 'Pekan Mode Sirkular: Olah Kain Perca',
                'description'              => 'Limbah tekstil konveksi menjadi sorotan komunitas eco-fashion. Pesanan yang menggunakan bahan Tekstil berhak atas pengali 1.75x!',
                'target_material_category' => 'Tekstil',
                'multiplier'               => 1.75,
                'is_active'                => false,
            ],
            [
                'title'                    => 'Kilau Kaca Daur Ulang',
                'description'              => 'Botol kaca bekas dapat didaur ulang tanpa batas tanpa menurunkan kualitas. Dapatkan bonus 1.5x untuk setiap kerajinan berbahan Kaca!',
                'target_material_category' => 'Kaca',
                'multiplier'               => 1.50,
                'is_active'                => false,
            ],
        ];

        foreach ($trends as $trend) {
            EcoTrend::updateOrCreate(
                ['title' => $trend['title']],
                $trend
            );
        }
    }
}
