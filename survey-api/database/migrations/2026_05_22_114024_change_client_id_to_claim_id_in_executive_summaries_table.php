<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('executive_summaries', 'client_id') && ! Schema::hasColumn('executive_summaries', 'claim_id')) {
            Schema::table('executive_summaries', function (Blueprint $table) {
                if ($this->foreignKeyExists('executive_summaries', 'executive_summaries_client_id_foreign')) {
                    $table->dropForeign(['client_id']);
                }

                if ($this->indexExists('executive_summaries', 'executive_summaries_client_id_unique')) {
                    $table->dropUnique('executive_summaries_client_id_unique');
                }

                $table->renameColumn('client_id', 'claim_id');
            });
        }

        if (! Schema::hasColumn('executive_summaries', 'claim_id')) {
            Schema::table('executive_summaries', function (Blueprint $table) {
                $table->foreignId('claim_id')->after('id')->constrained('claims')->onDelete('cascade');
            });
        } elseif (! $this->foreignKeyExists('executive_summaries', 'executive_summaries_claim_id_foreign')) {
            DB::statement("
                UPDATE executive_summaries es
                SET claim_id = (
                    SELECT MIN(c.id)
                    FROM claims c
                    WHERE c.client_id = es.claim_id
                )
                WHERE NOT EXISTS (
                    SELECT 1 FROM claims c1 WHERE c1.id = es.claim_id
                )
                AND EXISTS (
                    SELECT 1 FROM claims c2 WHERE c2.client_id = es.claim_id
                )
            ");

            DB::statement("
                DELETE es
                FROM executive_summaries es
                WHERE NOT EXISTS (
                    SELECT 1 FROM claims c WHERE c.id = es.claim_id
                )
            ");

            Schema::table('executive_summaries', function (Blueprint $table) {
                $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
            });
        }

        if (! $this->indexExists('executive_summaries', 'executive_summaries_claim_id_unique')) {
            Schema::table('executive_summaries', function (Blueprint $table) {
                $table->unique('claim_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('executive_summaries', 'claim_id') && ! Schema::hasColumn('executive_summaries', 'client_id')) {
            Schema::table('executive_summaries', function (Blueprint $table) {
                if ($this->foreignKeyExists('executive_summaries', 'executive_summaries_claim_id_foreign')) {
                    $table->dropForeign(['claim_id']);
                }

                if ($this->indexExists('executive_summaries', 'executive_summaries_claim_id_unique')) {
                    $table->dropUnique('executive_summaries_claim_id_unique');
                }

                $table->renameColumn('claim_id', 'client_id');
            });
        }

        if (! $this->foreignKeyExists('executive_summaries', 'executive_summaries_client_id_foreign') && Schema::hasColumn('executive_summaries', 'client_id')) {
            Schema::table('executive_summaries', function (Blueprint $table) {
                $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            });
        }

        if (! $this->indexExists('executive_summaries', 'executive_summaries_client_id_unique') && Schema::hasColumn('executive_summaries', 'client_id')) {
            Schema::table('executive_summaries', function (Blueprint $table) {
                $table->unique('client_id');
            });
        }
    }

    private function foreignKeyExists(string $table, string $name): bool
    {
        return (int) DB::table('information_schema.REFERENTIAL_CONSTRAINTS')
            ->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $name)
            ->count() > 0;
    }

    private function indexExists(string $table, string $name): bool
    {
        return (int) DB::table('information_schema.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $name)
            ->count() > 0;
    }
};
