<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_data', function (Blueprint $table) {
            if (!Schema::hasColumn('medical_data', 'hospital_name')) {
                $table->string('hospital_name')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('medical_data', 'patient_name')) {
                $table->string('patient_name')->nullable()->after('hospital_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('medical_data', function (Blueprint $table) {
            if (Schema::hasColumn('medical_data', 'patient_name')) {
                $table->dropColumn('patient_name');
            }
            if (Schema::hasColumn('medical_data', 'hospital_name')) {
                $table->dropColumn('hospital_name');
            }
        });
    }
};
