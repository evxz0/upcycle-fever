<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stage_sessions', function (Blueprint $table) {
            $table->json('processed_materials')->nullable();
        });

        Schema::create('eco_impact_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('summary');
            $table->text('narrative');
            $table->string('source')->default('fallback');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eco_impact_reports');
        Schema::table('stage_sessions', function (Blueprint $table) {
            $table->dropColumn('processed_materials');
        });
    }
};
