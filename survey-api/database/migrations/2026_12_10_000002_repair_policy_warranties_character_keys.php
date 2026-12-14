<?php

use App\Support\PolicyWarranties;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The policy editor once received warranties as raw JSON text and spread it into one key per
// character ("0" => "[", ...). Each save merged those keys back, so some rows grew to megabytes
// and froze the editor. Rewrite affected rows with only their named warranty fields.
return new class extends Migration {
    public function up(): void
    {
        DB::table('policies')
            ->select('id')
            ->whereNotNull('warranties')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $stored = DB::table('policies')->where('id', $row->id)->value('warranties');
                    if (! PolicyWarranties::needsRepair($stored)) {
                        continue;
                    }
                    DB::table('policies')
                        ->where('id', $row->id)
                        ->update(['warranties' => json_encode(PolicyWarranties::normalize($stored))]);
                }
            });
    }

    public function down(): void
    {
        // The removed per-character keys carried no data.
    }
};
