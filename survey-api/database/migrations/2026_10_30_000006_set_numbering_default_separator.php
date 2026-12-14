<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void { DB::table('numbering_settings')->update(['separator' => '/']); }
    public function down(): void { DB::table('numbering_settings')->update(['separator' => '-']); }
};
