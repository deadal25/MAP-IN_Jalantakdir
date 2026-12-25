<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('succession_positions', function (Blueprint $table) {
            if (!Schema::hasColumn('succession_positions', 'division')) {
                $table->string('division')->nullable()->after('target_position');
            }
            if (!Schema::hasColumn('succession_positions', 'section')) {
                $table->string('section')->nullable()->after('department');
            }
        });
    }

    public function down(): void
    {
        Schema::table('succession_positions', function (Blueprint $table) {
            $table->dropColumn(['division', 'section']);
        });
    }
};
