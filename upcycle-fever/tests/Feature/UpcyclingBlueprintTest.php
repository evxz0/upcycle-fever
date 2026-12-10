<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Material;
use App\Models\Recipe;
use App\Models\Tool;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpcyclingBlueprintTest extends TestCase
{
    use RefreshDatabase;

    protected User $player;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MaterialSeeder::class);
        $this->seed(ToolSeeder::class);
        $this->seed(RecipeSeeder::class);

        $this->player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
        ]);
    }

    /**
     * PBI-019 AC 1 & AC 2: Craft pertama kali memicu modal Upcycling Blueprint dengan 4 field wajib.
     * PBI-019 AC 3: Craft berikutnya untuk resep yang sama TIDAK memicu modal lagi.
     */
    public function test_first_craft_triggers_blueprint_modal_and_subsequent_craft_does_not(): void
    {
        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();
        $botolPet = Material::where('slug', 'botol-plastik-pet')->firstOrFail();
        $kain     = Material::where('slug', 'kain-perca-denim-katun')->firstOrFail();

        InventoryItem::updateOrCreate(
            ['user_id' => $this->player->id, 'item_type' => 'material', 'material_id' => $botolPet->id, 'recipe_id' => null],
            ['quantity' => 5]
        );
        InventoryItem::updateOrCreate(
            ['user_id' => $this->player->id, 'item_type' => 'material', 'material_id' => $kain->id, 'recipe_id' => null],
            ['quantity' => 5]
        );

        // 1st craft -> show_blueprint_modal = true + 4 required fields
        $firstResponse = $this->actingAs($this->player)->postJson(route('api.workbench.craft'), [
            'material_ids' => [$botolPet->id, $kain->id],
            'tool_id'      => $scissors->id,
        ]);

        $firstResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('show_blueprint_modal', true)
            ->assertJsonStructure([
                'blueprint' => [
                    'craft_name',
                    'base_materials',
                    'estimated_utility_value',
                    'fun_fact',
                ],
            ]);

        // 2nd craft of the same recipe -> show_blueprint_modal = false
        $secondResponse = $this->actingAs($this->player)->postJson(route('api.workbench.craft'), [
            'material_ids' => [$botolPet->id, $kain->id],
            'tool_id'      => $scissors->id,
        ]);

        $secondResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('show_blueprint_modal', false)
            ->assertJsonPath('blueprint', null);
    }

    /**
     * PBI-021 AC 1 & AC 2: Fakta unik digenerasi AI & disimpan di DB; panggilan berikutnya membaca dari cache DB tanpa memicu API.
     */
    public function test_blueprint_fun_fact_is_cached_in_database_on_subsequent_calls(): void
    {
        $recipe = Recipe::firstOrFail();
        $recipe->update([
            'estimated_utility_value' => null,
            'fun_fact'                => null,
        ]);

        // 1st call -> generates & stores in DB
        $first = $this->getJson(route('api.blueprints.fun-fact', $recipe));
        $first->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.source', 'gemini_api');

        $recipe->refresh();
        $this->assertNotEmpty($recipe->fun_fact);
        $this->assertNotEmpty($recipe->estimated_utility_value);

        // 2nd call -> reads directly from database_cache without calling Gemini API
        $second = $this->getJson(route('api.blueprints.fun-fact', $recipe));
        $second->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.source', 'database_cache')
            ->assertJsonPath('data.fun_fact', $recipe->fun_fact);
    }
}
