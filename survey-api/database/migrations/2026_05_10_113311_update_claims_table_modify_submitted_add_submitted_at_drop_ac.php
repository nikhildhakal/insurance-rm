<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Change enum to string first
        DB::statement("ALTER TABLE claims MODIFY submitted VARCHAR(20)");

        // Step 2: Now safely update values
        DB::statement("UPDATE claims SET submitted = CASE 
        WHEN submitted = 'approved' THEN '1' 
        ELSE '0' 
    END");

        // Step 3: Now change to boolean
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn('ac');
            $table->boolean('submitted')->default(false)->change();
            $table->dateTime('submitted_at')->nullable()->after('submitted');
        });
    }
};
