<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sub-ledger tag: which client/agent a control-account line belongs to.
        Schema::table('transactions', function (Blueprint $table) {
            $table->nullableMorphs('party');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropMorphs('party');
        });
    }
};
