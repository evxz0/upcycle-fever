<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Material;
use App\Models\Recipe;
use App\Models\Tool;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $player;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->player = User::factory()->create(['role' => 'player', 'is_active' => true]);
    }

    public function test_non_admin_cannot_access_admin_content_crud(): void
    {
        $this->actingAs($this->player)->get(route('admin.content'))->assertStatus(403);
        $this->actingAs($this->player)->post(route('admin.categories.store'), ['name' => 'Elektronik'])->assertStatus(403);
    }

    public function test_admin_can_crud_all_five_content_domains(): void
    {
        // 1. Kategori Gudang Pilah
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Elektronik', 'icon' => '🔌', 'description' => 'Limbah kabel & gadget', 'sort_order' => 6,
        ])->assertRedirect(route('admin.content', ['tab' => 'categories']));
        $cat = WasteCategory::where('name', 'Elektronik')->firstOrFail();

        // 2. Ensiklopedia (Material)
        $this->actingAs($this->admin)->post(route('admin.materials.store'), [
            'name' => 'Kabel Bekas', 'category' => 'Elektronik', 'type' => 'Anorganik', 'icon' => '🔌', 'eco_impact' => 30, 'is_active' => 1,
        ])->assertRedirect(route('admin.content', ['tab' => 'materials']));
        $mat = Material::where('name', 'Kabel Bekas')->firstOrFail();

        // Rename category cascades to material.category
        $this->actingAs($this->admin)->put(route('admin.categories.update', $cat), [
            'name' => 'E-Waste', 'icon' => '🔋', 'description' => 'Elektronik rumah tangga', 'sort_order' => 6,
        ])->assertRedirect(route('admin.content', ['tab' => 'categories']));
        $this->assertEquals('E-Waste', $mat->fresh()->category);

        // New category appears on public views
        $this->get(route('inventory.warehouse'))->assertStatus(200)->assertSee('E-Waste');
        $this->get(route('materials.index'))->assertStatus(200)->assertSee('E-Waste');

        // 3. Tool Shop
        $this->actingAs($this->admin)->post(route('admin.tools.store'), [
            'name' => 'Solder Mini', 'icon' => '🛠️', 'action_type' => 'solder', 'coin_cost' => 100, 'max_level' => 3, 'is_shop_item' => 1,
        ])->assertRedirect(route('admin.content', ['tab' => 'tools']));
        $tool = Tool::where('name', 'Solder Mini')->firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.tools.update', $tool), [
            'name' => 'Solder Pro', 'icon' => '⚡', 'action_type' => 'solder', 'coin_cost' => 150, 'max_level' => 3, 'is_shop_item' => 1,
        ])->assertRedirect(route('admin.content', ['tab' => 'tools']));
        $this->assertEquals('Solder Pro', $tool->fresh()->name);

        // 4. Blueprint (Recipe)
        $this->actingAs($this->admin)->post(route('admin.recipes.store'), [
            'name' => 'Lampu Kabel Retro', 'tool_id' => $tool->id, 'output_icon' => '💡',
            'eco_points' => 45, 'coin_reward' => 80, 'is_locked_by_default' => 1, 'unlock_cost' => 120, 'tier' => 'advanced',
            'ingredients' => [['material_id' => $mat->id, 'quantity' => 2]],
        ])->assertRedirect(route('admin.content', ['tab' => 'recipes']));
        $recipe = Recipe::where('name', 'Lampu Kabel Retro')->firstOrFail();
        $this->assertCount(1, $recipe->ingredients);

        // 5. Lencana (Achievement)
        $this->actingAs($this->admin)->post(route('admin.achievements.store'), [
            'name' => 'Pejuang E-Waste', 'icon' => '🔋', 'criteria_type' => 'eco_points',
            'criteria_label' => 'Raih 300 Eco-Points', 'hint' => 'Olahlah limbah elektronik!', 'target' => 300, 'sort_order' => 9,
        ])->assertRedirect(route('admin.content', ['tab' => 'achievements']));
        $ach = Achievement::where('name', 'Pejuang E-Waste')->firstOrFail();

        // Delete all 5
        $this->actingAs($this->admin)->delete(route('admin.achievements.destroy', $ach))->assertRedirect();
        $this->actingAs($this->admin)->delete(route('admin.recipes.destroy', $recipe))->assertRedirect();
        $this->actingAs($this->admin)->delete(route('admin.tools.destroy', $tool))->assertRedirect();
        $this->actingAs($this->admin)->delete(route('admin.materials.destroy', $mat))->assertRedirect();
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $cat))->assertRedirect();

        $this->assertDatabaseMissing('waste_categories', ['id' => $cat->id]);
        $this->assertDatabaseMissing('materials', ['id' => $mat->id]);
        $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
        $this->assertDatabaseMissing('tools', ['id' => $tool->id]);
        $this->assertDatabaseMissing('achievements', ['id' => $ach->id]);
    }
}
