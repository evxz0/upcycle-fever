<?php

namespace Database\Seeders;

use App\Models\Tool;
use Illuminate\Database\Seeder;

class ToolSeeder extends Seeder
{
    public function run(): void
    {
        $tools = [
            [
                'name'               => 'Gunting Cepat',
                'slug'               => 'gunting-serbaguna',
                'icon'               => '✂️',
                'action_type'        => 'potong',
                'description'        => 'Memotong botol plastik, kain perca, dan karton dengan presisi tinggi.',
                'level_required'     => 1,
                'coin_cost'          => 100,
                'max_level'          => 3,
                'is_shop_item'       => true,
                'effect_description' => 'Mempercepat durasi pemotongan bahan limbah di meja kerja hingga 40% (2,0s → 1,2s).',
                'upgrade_tiers'      => [
                    [
                        'level'  => 1,
                        'cost'   => 0,
                        'effect' => 'Durasi kerja standar 2,0 detik (0% lebih cepat).',
                    ],
                    [
                        'level'  => 2,
                        'cost'   => 100,
                        'effect' => 'Durasi potong 20% lebih cepat (1,6 detik).',
                    ],
                    [
                        'level'  => 3,
                        'cost'   => 200,
                        'effect' => 'Durasi potong 40% lebih cepat (1,2 detik).',
                    ],
                ],
                'sort_order'         => 1,
            ],
            [
                'name'               => 'Dispenser Lem Efisien',
                'slug'               => 'lem-tembak-panas',
                'icon'               => '🔫',
                'action_type'        => 'rekat',
                'description'        => 'Merekatkan tutup botol, kardus, dan bahan daur ulang agar kokoh dan hemat.',
                'level_required'     => 1,
                'coin_cost'          => 120,
                'max_level'          => 3,
                'is_shop_item'       => true,
                'effect_description' => 'Mempercepat durasi perekatan bahan di meja kerja hingga 40% (2,0s → 1,2s).',
                'upgrade_tiers'      => [
                    [
                        'level'  => 1,
                        'cost'   => 0,
                        'effect' => 'Durasi rekat standar 2,0 detik (0% lebih cepat).',
                    ],
                    [
                        'level'  => 2,
                        'cost'   => 120,
                        'effect' => 'Durasi rekat 20% lebih cepat (1,6 detik).',
                    ],
                    [
                        'level'  => 3,
                        'cost'   => 240,
                        'effect' => 'Durasi rekat 40% lebih cepat (1,2 detik).',
                    ],
                ],
                'sort_order'         => 2,
            ],
            [
                'name'               => 'Kuas Cat Presisi',
                'slug'               => 'kuas-cat-warna',
                'icon'               => '🖌️',
                'action_type'        => 'lukis',
                'description'        => 'Memberi warna dan motif indah pada kaca, kaleng, dan botol bekas.',
                'level_required'     => 1,
                'coin_cost'          => 150,
                'max_level'          => 3,
                'is_shop_item'       => true,
                'effect_description' => 'Mempercepat durasi pengecatan karya di meja kerja hingga 40% (2,0s → 1,2s).',
                'upgrade_tiers'      => [
                    [
                        'level'  => 1,
                        'cost'   => 0,
                        'effect' => 'Durasi lukis standar 2,0 detik (0% lebih cepat).',
                    ],
                    [
                        'level'  => 2,
                        'cost'   => 150,
                        'effect' => 'Durasi lukis 20% lebih cepat (1,6 detik).',
                    ],
                    [
                        'level'  => 3,
                        'cost'   => 300,
                        'effect' => 'Durasi lukis 40% lebih cepat (1,2 detik).',
                    ],
                ],
                'sort_order'         => 3,
            ],
            [
                'name'               => 'Pisau Cutter Presisi',
                'slug'               => 'pisau-cutter-presisi',
                'icon'               => '🔪',
                'action_type'        => 'ukir',
                'description'        => 'Melubangi kaleng aluminium dan memotong pola karton tebal.',
                'level_required'     => 1,
                'coin_cost'          => 0,
                'max_level'          => 1,
                'is_shop_item'       => false,
                'effect_description' => 'Alat dasar untuk mengukir motif kaleng dan pola karton tebal.',
                'upgrade_tiers'      => [
                    [
                        'level'  => 1,
                        'cost'   => 0,
                        'effect' => 'Ketajaman ukir standar.',
                    ],
                ],
                'sort_order'         => 4,
            ],
        ];

        foreach ($tools as $t) {
            Tool::updateOrCreate(['slug' => $t['slug']], $t);
        }
    }
}

