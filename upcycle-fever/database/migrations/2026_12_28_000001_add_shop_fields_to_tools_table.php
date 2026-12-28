<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            if (!Schema::hasColumn('tools', 'description')) {
                $table->text('description')->nullable()->after('action_type');
            }
            if (!Schema::hasColumn('tools', 'level_required')) {
                $table->unsignedTinyInteger('level_required')->default(1)->after('description');
            }
            if (!Schema::hasColumn('tools', 'coin_cost')) {
                $table->unsignedInteger('coin_cost')->default(0)->after('level_required');
            }
            if (!Schema::hasColumn('tools', 'max_level')) {
                $table->unsignedTinyInteger('max_level')->default(3)->after('coin_cost');
            }
            if (!Schema::hasColumn('tools', 'is_shop_item')) {
                $table->boolean('is_shop_item')->default(false)->after('max_level');
            }
            if (!Schema::hasColumn('tools', 'effect_description')) {
                $table->text('effect_description')->nullable()->after('is_shop_item');
            }
            if (!Schema::hasColumn('tools', 'upgrade_tiers')) {
                $table->json('upgrade_tiers')->nullable()->after('effect_description');
            }
            if (!Schema::hasColumn('tools', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('upgrade_tiers');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter([
                'level_required',
                'coin_cost',
                'max_level',
                'is_shop_item',
                'effect_description',
                'upgrade_tiers',
                'sort_order',
            ], fn ($col) => Schema::hasColumn('tools', $col)));

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};

