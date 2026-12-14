<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_officers', function (Blueprint $table) {
            $table->string('marketing_code')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('field_officers', function (Blueprint $table) {
            $table->string('marketing_code')->nullable(false)->change();
        });
    }
};
