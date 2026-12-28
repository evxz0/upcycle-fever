<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Recipe;
use App\Models\Tool;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        $scissors = Tool::where('slug', 'gunting-serbaguna')->first();
        $glueGun  = Tool::where('slug', 'lem-tembak-panas')->first();
        $brush    = Tool::where('slug', 'kuas-cat-warna')->first();
        $cutter   = Tool::where('slug', 'pisau-cutter-presisi')->first();

        $botolPet = Material::where('slug', 'botol-plastik-pet')->first();
        $kardus   = Material::where('slug', 'kardus-karton-bekas')->first();
        $kaleng   = Material::where('slug', 'kaleng-minuman-aluminium')->first();
        $kain     = Material::where('slug', 'kain-perca-denim-katun')->first();
        $kaca     = Material::where('slug', 'botol-kaca-bening')->first();
        $tutup    = Material::where('slug', 'tutup-botol-hdpe')->first();

        $recipes = [
            [
                'name'                    => 'Pot Gantung Tanaman Hias',
                'slug'                    => 'pot-gantung-tanaman-hias',
                'tool_id'                 => $scissors?->id,
                'output_icon'             => '🪴',
                'description'             => 'Pot tanaman mandiri berbahan botol plastik bekas dengan hiasan tali kain.',
                'estimated_utility_value' => 'Rp 25.000 – Rp 40.000 (Dekorasi & Kebun Mini)',
                'fun_fact'                => 'Botol plastik PET butuh hingga 450 tahun untuk terurai. Mengubahnya menjadi pot gantung mengurangi sampah plastik sekaligus memperindah ruang hijau.',
                'eco_points'              => 35,
                'coin_reward'             => 60,
                'ingredients'             => [
                    $botolPet?->id => 1,
                    $kain?->id     => 1,
                ],
            ],
            [
                'name'                    => 'Wadah Pensil Karakter Meja',
                'slug'                    => 'wadah-pensil-karakter-meja',
                'tool_id'                 => $glueGun?->id,
                'output_icon'             => '✏️',
                'description'             => 'Organizer meja belajar estetik berbahan karton tebal.',
                'estimated_utility_value' => 'Rp 15.000 – Rp 30.000 (Alat Tulis & Organizer)',
                'fun_fact'                => 'Mendaur ulang 1 ton kardus bekas dapat menyelamatkan sekitar 17 pohon dan menghemat lebih dari 4.000 kWh energi listrik.',
                'eco_points'              => 25,
                'coin_reward'             => 45,
                'ingredients'             => [
                    $kardus?->id => 1,
                ],
            ],
            [
                'name'                    => 'Lampu Tidur Kaca Estetik',
                'slug'                    => 'lampu-tidur-kaca-estetik',
                'tool_id'                 => $brush?->id,
                'output_icon'             => '💡',
                'description'             => 'Botol kaca bekas dilukis motif daun dengan pencahayaan hangat.',
                'estimated_utility_value' => 'Rp 50.000 – Rp 85.000 (Lampu Hias Interior)',
                'fun_fact'                => 'Kaca dapat didaur ulang dan dimanfaatkan ulang tanpa batas tanpa kehilangan kejernihan maupun kekuatannya.',
                'eco_points'              => 40,
                'coin_reward'             => 75,
                'ingredients'             => [
                    $kaca?->id => 1,
                ],
            ],
            [
                'name'                    => 'Tatakan Cangkir Daur Ulang',
                'slug'                    => 'tatakan-cangkir-daur-ulang',
                'tool_id'                 => $glueGun?->id,
                'output_icon'             => '☕',
                'description'             => 'Tatakan gelas tahan panas dari lelehan tutup botol HDPE warna-warni.',
                'estimated_utility_value' => 'Rp 10.000 – Rp 20.000 (Aksesori Meja Makan)',
                'fun_fact'                => 'Tutup botol plastik berjenis HDPE (#2) tahan panas dan sangat kuat, sehingga sering diolah menjadi tatakan, papan, hingga furnitur.',
                'eco_points'              => 20,
                'coin_reward'             => 35,
                'ingredients'             => [
                    $tutup?->id => 1,
                ],
            ],
            [
                'name'                    => 'Tempat Lilin Kaleng Retro',
                'slug'                    => 'tempat-lilin-kaleng-retro',
                'tool_id'                 => $cutter?->id,
                'output_icon'             => '🪔',
                'description'             => 'Kaleng minuman aluminium dengan ukiran lubang motif cahaya lilin.',
                'estimated_utility_value' => 'Rp 20.000 – Rp 35.000 (Dekorasi Cahaya)',
                'fun_fact'                => 'Memanfaatkan ulang atau mendaur ulang kaleng aluminium menghemat hingga 95% energi dibandingkan memproduksi aluminium baru dari bijih bauksit.',
                'eco_points'              => 30,
                'coin_reward'             => 50,
                'is_locked_by_default'    => false,
                'unlock_cost'             => 0,
                'tier'                    => 'starter',
                'ingredients'             => [
                    $kaleng?->id => 1,
                ],
            ],
            // Resep Tingkat Lanjut (Terkunci di Tool Shop — PBI-027)
            [
                'name'                    => 'Tas Tote Denim Patchwork',
                'slug'                    => 'tas-tote-denim-patchwork',
                'tool_id'                 => $scissors?->id,
                'output_icon'             => '👜',
                'description'             => 'Tas belanja ramah lingkungan dari kain perca denim dengan alas karton kokoh.',
                'estimated_utility_value' => 'Rp 75.000 – Rp 120.000 (Fashion Sirkular)',
                'fun_fact'                => 'Industri tekstil menyumbang sekitar 10% emisi karbon global. Memanfaatkan kain perca denim menjadi tas tote membantu mengurangi limbah tekstil dan pemakaian kantong plastik sekali pakai.',
                'eco_points'              => 60,
                'coin_reward'             => 110,
                'is_locked_by_default'    => true,
                'unlock_cost'             => 140,
                'tier'                    => 'advanced',
                'ingredients'             => [
                    $kain?->id   => 1,
                    $kardus?->id => 1,
                ],
            ],
            [
                'name'                    => 'Rak Organizer Meja Modular',
                'slug'                    => 'rak-organizer-meja-modular',
                'tool_id'                 => $glueGun?->id,
                'output_icon'             => '🗄️',
                'description'             => 'Rak penyimpanan meja bertingkat dari kardus tebal dengan pengunci tutup botol HDPE.',
                'estimated_utility_value' => 'Rp 80.000 – Rp 135.000 (Furnitur Mini)',
                'fun_fact'                => 'Menggabungkan karton berstruktur lipat dengan tutup botol HDPE yang keras menciptakan penyangga modular tahan lama tanpa membeli rak plastik baru.',
                'eco_points'              => 70,
                'coin_reward'             => 130,
                'is_locked_by_default'    => true,
                'unlock_cost'             => 180,
                'tier'                    => 'advanced',
                'ingredients'             => [
                    $kardus?->id => 1,
                    $tutup?->id  => 1,
                ],
            ],
            [
                'name'                    => 'Vas Mozaik Kaca & Aluminium',
                'slug'                    => 'vas-mozaik-kaca-aluminium',
                'tool_id'                 => $brush?->id,
                'output_icon'             => '🏺',
                'description'             => 'Vas dekoratif bernilai tinggi dari botol kaca bening berlapis aksen kaleng aluminium lukis.',
                'estimated_utility_value' => 'Rp 100.000 – Rp 175.000 (Kriya Dekorasi Premium)',
                'fun_fact'                => 'Perpaduan kaca dan aluminium—dua material yang 100% dapat didaur ulang berulang kali—menciptakan produk kriya bernilai seni tinggi sesuai prinsip SDG 12.5.',
                'eco_points'              => 85,
                'coin_reward'             => 160,
                'is_locked_by_default'    => true,
                'unlock_cost'             => 220,
                'tier'                    => 'advanced',
                'ingredients'             => [
                    $kaca?->id   => 1,
                    $kaleng?->id => 1,
                ],
            ],
        ];

        foreach ($recipes as $r) {
            $ingredients = $r['ingredients'];
            unset($r['ingredients']);

            $recipe = Recipe::updateOrCreate(['slug' => $r['slug']], $r);

            $syncData = [];
            foreach ($ingredients as $matId => $qty) {
                if ($matId) {
                    $syncData[$matId] = ['quantity' => $qty];
                }
            }
            $recipe->ingredients()->sync($syncData);
        }
    }
}

