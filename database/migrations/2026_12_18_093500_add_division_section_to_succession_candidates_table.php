<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('succession_candidates', function (Blueprint $table) {
            if (!Schema::hasColumn('succession_candidates', 'division')) {
                $table->string('division')->nullable()->after('candidate_name');
            }
            if (!Schema::hasColumn('succession_candidates', 'section')) {
                $table->string('section')->nullable()->after('current_department');
            }
        });
    }

    public function down(): void
    {
        Schema::table('succession_candidates', function (Blueprint $table) {
            $table->dropColumn(['division', 'section']);
        });
    }
};
