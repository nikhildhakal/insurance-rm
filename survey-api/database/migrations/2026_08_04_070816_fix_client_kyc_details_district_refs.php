<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (['province_id', 'district_id', 'local_level_id', 'id_issue_district_id'] as $col) {
            $this->dropForeignIfExists('client_kyc_details', $col);
        }

        Schema::table('client_kyc_details', function (Blueprint $table) {
            foreach (['province_id', 'district_id', 'local_level_id', 'id_issue_district_id'] as $col) {
                if (Schema::hasColumn('client_kyc_details', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->unsignedTinyInteger('province_id')->nullable()->after('gender_id');
            $table->foreignId('district_id')->nullable()->after('province_id')->constrained('districts')->nullOnDelete();
            $table->foreignId('local_level_id')->nullable()->after('district_id')->constrained('municipalities')->nullOnDelete();
            $table->foreignId('id_issue_district_id')->nullable()->after('passport_no')->constrained('districts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['district_id', 'local_level_id', 'id_issue_district_id'] as $col) {
            $this->dropForeignIfExists('client_kyc_details', $col);
        }
        Schema::table('client_kyc_details', function (Blueprint $table) {
            $table->dropColumn(['province_id', 'district_id', 'local_level_id', 'id_issue_district_id']);
        });
    }

    private function dropForeignIfExists(string $table, string $column): void
    {
        $constraint = DB::selectOne("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?
            AND REFERENCED_TABLE_NAME IS NOT NULL
            LIMIT 1
        ", [$table, $column]);

        if ($constraint) {
            DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `{$constraint->CONSTRAINT_NAME}`");
        }
    }
};
