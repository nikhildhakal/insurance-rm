<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('numbering_settings')->where('type', 'document')->update([
            'components' => json_encode(['policy_number', 'branch_code', 'department_code', 'class_code', 'policy_type_code', 'sequence', 'fiscal_year']),
            'separator' => '/',
        ]);
    }
    public function down(): void {}
};
