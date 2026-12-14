<?php

use App\Http\Controllers\Api\PolicyController;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Issues endorsement and credit note numbers to credit notes saved before these numbers existed. */
return new class extends Migration {
    public function up(): void
    {
        $policies = DB::table('policies')->whereNull('deleted_at')->whereNotNull('credit_note_generated_at')
            ->orderBy('credit_note_generated_at')->orderBy('id')->get();

        foreach ($policies as $policy) {
            DB::transaction(fn () => app(PolicyController::class)->issueCreditNoteNumbers($policy));
        }
    }

    public function down(): void
    {
        // Issued numbers are accounting records and are intentionally kept.
    }
};
