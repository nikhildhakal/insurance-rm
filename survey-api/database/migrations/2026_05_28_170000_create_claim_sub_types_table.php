<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create claim_sub_types table
        Schema::create('claim_sub_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert initial sub-types
        $subTypes = [
            [
                'name' => 'general',
                'display_name' => 'General',
                'description' => 'General / standard claims',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'no_claims',
                'display_name' => 'No Claims',
                'description' => 'No claim verification',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'knock_for_knock',
                'display_name' => 'Knock For Knock',
                'description' => 'Knock-for-knock handling',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'auto_plus',
                'display_name' => 'Auto Plus',
                'description' => 'Auto plus policy coverage',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];
        DB::table('claim_sub_types')->insert($subTypes);

        // Add claim_sub_type_id to claims table
        Schema::table('claims', function (Blueprint $table) {
            $table->foreignId('claim_sub_type_id')
                ->nullable()
                ->after('claim_type_id')
                ->constrained('claim_sub_types')
                ->nullOnDelete();
        });

        // Migrate existing data from claims.sub_type to claim_sub_type_id
        $subTypeIds = DB::table('claim_sub_types')->pluck('id', 'name');

        if ($subTypeIds->isNotEmpty()) {
            // Update no_claim
            DB::table('claims')
                ->where('sub_type', 'no_claim')
                ->orWhere('sub_type', 'no_claims')
                ->update(['claim_sub_type_id' => $subTypeIds['no_claims']]);

            // Update knock_for_knock
            DB::table('claims')
                ->where('sub_type', 'knock_for_knock')
                ->update(['claim_sub_type_id' => $subTypeIds['knock_for_knock']]);

            // Update auto_plus
            DB::table('claims')
                ->where('sub_type', 'auto_plus')
                ->update(['claim_sub_type_id' => $subTypeIds['auto_plus']]);

            // All other claims (or where sub_type is null/something else) should default to general
            DB::table('claims')
                ->whereNull('claim_sub_type_id')
                ->update(['claim_sub_type_id' => $subTypeIds['general']]);
        }

        // Migrate any specific data from no_claims table into claims table
        if (Schema::hasTable('no_claims')) {
            $noClaims = DB::table('no_claims')->whereNotNull('claim_id')->get();
            foreach ($noClaims as $nc) {
                //
            }

            // Drop the no_claims table
            Schema::dropIfExists('no_claims');
        }

        // Drop the sub_type column from claims table
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn('sub_type');
        });
    }

    public function down(): void
    {
        // Recreate sub_type column
        Schema::table('claims', function (Blueprint $table) {
            $table->string('sub_type')->nullable()->after('claim_type_id');
        });

        // Populate sub_type column back from claim_sub_types name
        if (Schema::hasTable('claim_sub_types')) {
            $claims = DB::table('claims')
                ->join('claim_sub_types', 'claims.claim_sub_type_id', '=', 'claim_sub_types.id')
                ->select('claims.id', 'claim_sub_types.name')
                ->get();

            foreach ($claims as $c) {
                $oldName = match ($c->name) {
                    'no_claims' => 'no_claim',
                    default => $c->name,
                };
                DB::table('claims')
                    ->where('id', $c->id)
                    ->update(['sub_type' => $oldName]);
            }
        }

        // Drop foreign key and claim_sub_type_id column
        Schema::table('claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('claim_sub_type_id');
        });

        // Recreate no_claims table (without ac column)
        Schema::create('no_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->nullable()->constrained('claims')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('surveyor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('damage_id')->nullable()->constrained('damage_types')->nullOnDelete();
            $table->string('claim_type')->default('No Claim');
            $table->string('insurer');
            $table->timestamps();
        });

        // Populate no_claims table back from claims data
        if (Schema::hasTable('claim_sub_types')) {
            $noClaimsSubTypeId = DB::table('claim_sub_types')->where('name', 'no_claims')->value('id');
            if ($noClaimsSubTypeId) {
                $noClaimClaims = DB::table('claims')
                    ->where('claim_sub_type_id', $noClaimsSubTypeId)
                    ->get();

                foreach ($noClaimClaims as $c) {
                    DB::table('no_claims')->insert([
                        'claim_id' => $c->id,
                        'created_by' => $c->created_by,
                        'surveyor_id' => $c->assigned_surveyor_id,
                        'damage_id' => $c->damage_id,
                        'claim_type' => 'No Claim',
                        'insurer' => $c->insurer ?? 'Unknown',
                        'created_at' => $c->created_at,
                        'updated_at' => $c->updated_at,
                    ]);
                }
            }
        }

        // Drop claim_sub_types table
        Schema::dropIfExists('claim_sub_types');
    }
};
