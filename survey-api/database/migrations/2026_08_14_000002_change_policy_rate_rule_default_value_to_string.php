<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('policy_rate_rules', 'default_value')) {
            return;
        }

        match (DB::getDriverName()) {
            'mysql', 'mariadb' => DB::statement('ALTER TABLE policy_rate_rules MODIFY default_value VARCHAR(255) NULL'),
            'pgsql' => DB::statement('ALTER TABLE policy_rate_rules ALTER COLUMN default_value TYPE VARCHAR(255) USING default_value::VARCHAR'),
            default => null,
        };
    }

    public function down(): void
    {
        if (!Schema::hasColumn('policy_rate_rules', 'default_value')) {
            return;
        }

        match (DB::getDriverName()) {
            'mysql', 'mariadb' => DB::statement('ALTER TABLE policy_rate_rules MODIFY default_value DECIMAL(15, 4) NULL'),
            'pgsql' => DB::statement('ALTER TABLE policy_rate_rules ALTER COLUMN default_value TYPE DECIMAL(15, 4) USING NULLIF(default_value, \'\')::DECIMAL'),
            default => null,
        };
    }
};
