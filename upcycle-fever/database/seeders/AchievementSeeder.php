<?php

namespace Database\Seeders;

use App\Models\Achievement;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            [
                'code'           => 'first_upcycle',
                'icon'           => '🌱',
                'name'           => 'Langkah Hijau Pertama',
                'criteria_type'  => 'orders_completed',
                'criteria_label' => 'Selesaikan 1 pesanan upcycling pertama',
                'hint'           => 'Rakit bahan bekas di Meja Studio lalu sajikan kepada pelanggan pertamamu.',
                'target'         => 1,
                'sort_order'     => 1,
            ],
            [
                'code'           => 'recycle_plastic_bottles_50',
                'icon'           => '🧴',
                'name'           => 'Pahlawan Botol Plastik',
                'criteria_type'  => 'plastic_bottles_recycled',
                'criteria_label' => 'Daur ulang 50 botol plastik',
                'hint'           => 'Olah Botol Plastik PET dalam pesanan pelanggan yang tuntas hingga mencapai 50 botol.',
                'target'         => 50,
                'sort_order'     => 2,
            ],
            [
                'code'           => 'orders_master_10',
                'icon'           => '🛎️',
                'name'           => 'Pelayan Studio Andal',
                'criteria_type'  => 'orders_completed',
                'criteria_label' => 'Selesaikan 10 pesanan pelanggan',
                'hint'           => 'Layani 10 pesanan warga tepat waktu sebelum bar kesabaran mereka habis.',
                'target'         => 10,
                'sort_order'     => 3,
            ],
            [
                'code'           => 'eco_guardian_200',
                'icon'           => '🌍',
                'name'           => 'Penjaga Eco-Impact',
                'criteria_type'  => 'eco_points',
                'criteria_label' => 'Kumpulkan 200 Eco-Points',
                'hint'           => 'Raih minimal 200 Eco-Points dari hasil upcycling produk ramah lingkungan.',
                'target'         => 200,
                'sort_order'     => 4,
            ],
            [
                'code'           => 'eco_legend_1000',
                'icon'           => '🏆',
                'name'           => 'Duta SDG 12',
                'criteria_type'  => 'eco_points',
                'criteria_label' => 'Kumpulkan 1.000 Eco-Points',
                'hint'           => 'Terus hasilkan produk daur ulang berkualitas hingga total 1.000 Eco-Points terkumpul.',
                'target'         => 1000,
                'sort_order'     => 5,
            ],
            [
                'code'           => 'coin_collector_500',
                'icon'           => '🪙',
                'name'           => 'Pengusaha Sirkular',
                'criteria_type'  => 'coins',
                'criteria_label' => 'Kumpulkan 500 Koin Studio',
                'hint'           => 'Kumpulkan tabungan hingga 500 Koin Studio dari layanan cepat dan pesanan selesai.',
                'target'         => 500,
                'sort_order'     => 6,
            ],
            [
                'code'           => 'stage_finisher_3',
                'icon'           => '⏱️',
                'name'           => 'Master Manajemen Waktu',
                'criteria_type'  => 'stages_completed',
                'criteria_label' => 'Tuntaskan 3 sesi stage permainan',
                'hint'           => 'Mainkan dan selesaikan 3 sesi stage hingga rekapitulasi skor muncul.',
                'target'         => 3,
                'sort_order'     => 7,
            ],
            [
                'code'           => 'xp_crafter_150',
                'icon'           => '⭐',
                'name'           => 'Perajin Berpengalaman',
                'criteria_type'  => 'xp',
                'criteria_label' => 'Raih 150 XP dari aktivitas studio',
                'hint'           => 'Selesaikan berbagai pesanan studio untuk mengumpulkan total 150 XP.',
                'target'         => 150,
                'sort_order'     => 8,
            ],
        ];

        foreach ($achievements as $data) {
            Achievement::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}
