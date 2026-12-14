<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('surveyor_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        DB::statement('UPDATE clients c
            JOIN client_surveyor cs ON cs.client_id = c.id
            SET c.surveyor_id = cs.surveyor_id
            WHERE c.surveyor_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('surveyor_id');
        });
    }
};
