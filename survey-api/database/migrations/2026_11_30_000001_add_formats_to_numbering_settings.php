<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('numbering_settings', function (Blueprint $table) {
            $table->json('formats')->nullable()->after('codes');
        });
    }

    public function down(): void
    {
        Schema::table('numbering_settings', function (Blueprint $table) {
            $table->dropColumn('formats');
        });
    }
};
