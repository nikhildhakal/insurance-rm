<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('vehicle_particulars')
            ->whereRaw("LOWER(TRIM(COALESCE(ac, ''))) IN ('', '0', '1', 'true', 'false', 'yes', 'no', 'y', 'n', 'ac', 'n/a', 'na', 'none')")
            ->update(['ac' => null]);
    }

    public function down(): void
    {
        // This normalization intentionally discards invalid shorthand values.
    }
};
