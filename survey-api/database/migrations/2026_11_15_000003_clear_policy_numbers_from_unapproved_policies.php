<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('policies')
            ->whereNull('verified_at')
            ->whereNotNull('policy_number')
            ->update(['policy_number' => null]);

        DB::table('policy_documents')
            ->whereIn('policy_id', DB::table('policies')->whereNull('verified_at')->select('id'))
            ->whereNotNull('policy_number')
            ->update(['policy_number' => null]);
    }

    public function down(): void
    {
        // Policy numbers removed from unapproved drafts are intentionally not restored.
    }
};
