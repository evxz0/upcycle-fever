<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            if (!Schema::hasColumn('recipes', 'is_locked_by_default')) {
                $table->boolean('is_locked_by_default')->default(false)->after('coin_reward');
            }
            if (!Schema::hasColumn('recipes', 'unlock_cost')) {
                $table->unsignedInteger('unlock_cost')->default(0)->after('is_locked_by_default');
            }
            if (!Schema::hasColumn('recipes', 'tier')) {
                $table->string('tier', 20)->default('starter')->after('unlock_cost');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter([
                'is_locked_by_default',
                'unlock_cost',
                'tier',
            ], fn ($col) => Schema::hasColumn('recipes', $col)));

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};

