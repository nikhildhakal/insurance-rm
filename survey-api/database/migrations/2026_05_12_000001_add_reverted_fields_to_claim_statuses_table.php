<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('claim_statuses')) {
            return;
        }

        Schema::table('claim_statuses', function (Blueprint $table) {
            if (!Schema::hasColumn('claim_statuses', 'reverted_at')) {
                $table->timestamp('reverted_at')->nullable()->after('claim_settlement_at');
            }

            if (!Schema::hasColumn('claim_statuses', 'reverted_reason')) {
                $table->text('reverted_reason')->nullable()->after('reverted_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('claim_statuses')) {
            return;
        }

        Schema::table('claim_statuses', function (Blueprint $table) {
            $table->dropColumn(['reverted_at', 'reverted_reason']);
        });
    }
};
