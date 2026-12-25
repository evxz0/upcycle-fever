<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('eco_trends', 'source')) {
            Schema::table('eco_trends', function (Blueprint $table) {
                $table->string('source', 30)->default('fallback')->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('eco_trends', 'source')) {
            Schema::table('eco_trends', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
};
