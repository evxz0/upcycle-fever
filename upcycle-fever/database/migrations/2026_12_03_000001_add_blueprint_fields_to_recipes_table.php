<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            if (!Schema::hasColumn('recipes', 'estimated_utility_value')) {
                $table->string('estimated_utility_value')->nullable()->after('description');
            }
            if (!Schema::hasColumn('recipes', 'fun_fact')) {
                $table->text('fun_fact')->nullable()->after('estimated_utility_value');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->dropColumn(['estimated_utility_value', 'fun_fact']);
        });
    }
};
