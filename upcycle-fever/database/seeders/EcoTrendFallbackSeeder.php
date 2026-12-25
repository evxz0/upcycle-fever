<?php

namespace Database\Seeders;

use App\Models\EcoTrend;
use Illuminate\Database\Seeder;

class EcoTrendFallbackSeeder extends Seeder
{
    public function run(): void
    {
        $fallbacks = [
            [
                'title'                    => 'Kurasi SDG 12: Selamatkan Botol Plastik PET!',
                'description'              => 'Lebih dari 8 juta ton plastik berakhir di lautan setiap tahun. Mengolah botol plastik PET menjadi pot atau wadah serbaguna membantu menekan limbah sekali pakai. Pesanan berbahan Plastik mendapat bonus 2x!',
                'target_material_category' => 'Plastik',
                'multiplier'               => 2.00,
                'source'                   => 'fallback',
            ],
            [
                'title'                    => 'Kurasi SDG 12: Gerakan Daur Ulang Karton & Kertas',
                'description'              => 'Setiap 1 ton kertas dan kardus yang didaur ulang dapat menyelamatkan sekitar 17 pohon dewasa dan menghemat 4.000 kWh listrik. Pesanan berbahan Kertas/Karton meraih bonus 1.5x!',
                'target_material_category' => 'Kertas/Karton',
                'multiplier'               => 1.50,
                'source'                   => 'fallback',
            ],
            [
                'title'                    => 'Kurasi SDG 12: Efisiensi Energi Kaleng Aluminium',
                'description'              => 'Mendaur ulang kaleng logam aluminium hanya membutuhkan 5% energi dibanding menambang bauksit baru. Prioritaskan kerajinan berbahan Logam untuk bonus 2x!',
                'target_material_category' => 'Logam',
                'multiplier'               => 2.00,
                'source'                   => 'fallback',
            ],
            [
                'title'                    => 'Kurasi SDG 12: Mode Sirkular dari Kain Perca',
                'description'              => 'Industri tekstil menyumbang sekitar 10% emisi karbon global. Memanfaatkan kain perca denim & katun memperpanjang usia pakai serat kain. Pesanan berbahan Tekstil berbonus 1.75x!',
                'target_material_category' => 'Tekstil',
                'multiplier'               => 1.75,
                'source'                   => 'fallback',
            ],
            [
                'title'                    => 'Kurasi SDG 12: Kaca Abadi Tanpa Batas Daur Ulang',
                'description'              => 'Material kaca dapat didaur ulang berkali-kali tanpa menurunkan kejernihan maupun kekuatannya. Sulap botol kaca menjadi dekorasi bernilai tinggi dengan bonus 1.5x!',
                'target_material_category' => 'Kaca',
                'multiplier'               => 1.50,
                'source'                   => 'fallback',
            ],
            [
                'title'                    => 'Kurasi SDG 12: Pekan Bebas Kemasan Plastik Sekali Pakai',
                'description'              => 'Plastik kemasan membutuhkan ratusan tahun untuk terurai secara alami. Ubah plastik bekas menjadi karya fungsional tahan lama dan raih bonus 1.75x!',
                'target_material_category' => 'Plastik',
                'multiplier'               => 1.75,
                'source'                   => 'fallback',
            ],
        ];

        $hasActive = EcoTrend::active()->exists();

        foreach ($fallbacks as $idx => $item) {
            $existing = EcoTrend::where('title', $item['title'])->first();
            if ($existing) {
                $existing->update([
                    'description'              => $item['description'],
                    'target_material_category' => $item['target_material_category'],
                    'multiplier'               => $item['multiplier'],
                    'source'                   => 'fallback',
                ]);
            } else {
                EcoTrend::create(array_merge($item, [
                    'is_active' => !$hasActive && $idx === 0,
                ]));
            }
        }
    }
}
