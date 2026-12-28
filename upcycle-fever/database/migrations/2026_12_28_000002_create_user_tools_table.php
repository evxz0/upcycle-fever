<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->unsignedTinyInteger('level')->default(1);
            $table->timestamp('upgraded_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tool_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_tools');
    }
};

