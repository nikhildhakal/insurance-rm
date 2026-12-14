<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agent snapshot taken at approval; clients.agent_id may change later.
        Schema::table('policies', function (Blueprint $table) {
            $table->foreignId('agent_id')->nullable()->after('client_id')
                ->constrained('agents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agent_id');
        });
    }
};
