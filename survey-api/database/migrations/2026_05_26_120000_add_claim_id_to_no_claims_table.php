<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('no_claims', function (Blueprint $table) {
            $table->foreignId('claim_id')
                ->nullable()
                ->after('client_id')
                ->constrained('claims')
                ->nullOnDelete();
        });

        $noClaims = DB::table('no_claims')->whereNull('claim_id')->get();

        foreach ($noClaims as $noClaim) {
            $existingClaimId = DB::table('claims')
                ->where('client_id', $noClaim->client_id)
                ->where('sub_type', 'no_claim')
                ->orderByDesc('id')
                ->value('id');

            if (!$existingClaimId) {
                $existingClaimId = DB::table('claims')->insertGetId([
                    'client_id' => $noClaim->client_id,
                    'claim_type_id' => null,
                    'assigned_surveyor_id' => $noClaim->surveyor_id,
                    'created_by' => $noClaim->created_by,
                    'insurer' => $noClaim->insurer,
                    'claim_no' => 'NCL-' . str_pad((string) $noClaim->id, 6, '0', STR_PAD_LEFT),
                    'sub_type' => 'no_claim',
                    'damage_id' => $noClaim->damage_id,
                    'deputation_date' => $noClaim->created_at,
                    'deputation_time' => null,
                    'created_at' => $noClaim->created_at,
                    'updated_at' => $noClaim->updated_at,
                ]);

                DB::table('claim_statuses')->insert([
                    'claim_id' => $existingClaimId,
                    'report_submitted' => 0,
                    'created_at' => $noClaim->created_at,
                    'updated_at' => $noClaim->updated_at,
                ]);
            }

            DB::table('no_claims')
                ->where('id', $noClaim->id)
                ->update(['claim_id' => $existingClaimId]);
        }

        Schema::table('no_claims', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropIndex(['client_id', 'created_at']);
            $table->dropColumn('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('no_claims', function (Blueprint $table) {
            $table->foreignId('client_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        DB::table('no_claims')
            ->join('claims', 'claims.id', '=', 'no_claims.claim_id')
            ->update([
                'no_claims.client_id' => DB::raw('claims.client_id'),
            ]);

        Schema::table('no_claims', function (Blueprint $table) {
            $table->index(['client_id', 'created_at']);
            $table->dropConstrainedForeignId('claim_id');
        });
    }
};
