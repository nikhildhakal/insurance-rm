<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_data', function (Blueprint $table) {
            if (!Schema::hasColumn('medical_data', 'amount')) {
                $table->decimal('amount', 15, 2)->nullable()->after('main_loss_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('medical_data', function (Blueprint $table) {
            if (Schema::hasColumn('medical_data', 'amount')) {
                $table->dropColumn('amount');
            }
        });
    }
};
