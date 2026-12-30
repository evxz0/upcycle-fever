<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class TitleScreenTest extends TestCase
{
    public function test_guests_can_start_the_trial_and_see_its_guide(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee(route('guest.start'))
            ->assertSeeText('Bantu Budi')
            ->assertDontSee(route('profile.impact'));
    }

    public function test_players_can_enter_the_studio_and_revisit_their_reports(): void
    {
        $player = User::factory()->make(['role' => 'player']);

        $response = $this->actingAs($player)->get(route('home'));

        $response->assertOk()
            ->assertSeeInOrder([route('game.workbench'), 'Main Studio', route('profile.impact')])
            ->assertDontSee(route('guest.start'))
            ->assertDontSee(route('admin.dashboard'));
    }

    public function test_admins_can_open_the_dashboard_from_the_main_menu(): void
    {
        $admin = User::factory()->make(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('home'));

        $response->assertOk()
            ->assertSee(route('admin.dashboard'))
            ->assertDontSee(route('guest.start'));
    }
}
