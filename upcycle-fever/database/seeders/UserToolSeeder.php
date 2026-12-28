<?php

namespace Database\Seeders;

use App\Models\Tool;
use App\Models\User;
use App\Models\UserTool;
use Illuminate\Database\Seeder;

class UserToolSeeder extends Seeder
{
    public function run(): void
    {
        $shopTools = Tool::where('is_shop_item', true)->get();
        if ($shopTools->isEmpty()) {
            return;
        }

        $players = User::where('role', 'player')->get();

        foreach ($players as $player) {
            foreach ($shopTools as $tool) {
                UserTool::firstOrCreate(
                    [
                        'user_id' => $player->id,
                        'tool_id' => $tool->id,
                    ],
                    [
                        'level'       => 1,
                        'upgraded_at' => null,
                    ]
                );
            }
        }
    }
}

