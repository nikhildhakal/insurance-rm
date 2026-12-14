<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $legacyBranchIds = DB::table('policies')
            ->whereNotNull('branch_id')
            ->distinct()
            ->pluck('branch_id');

        $legacyUserNames = DB::table('users')
            ->whereIn('id', $legacyBranchIds)
            ->pluck('name', 'id');

        $branchesByName = DB::table('branches')
            ->whereNotNull('branch_name_english')
            ->get(['id', 'branch_name_english'])
            ->keyBy(fn ($branch) => strtolower(trim($branch->branch_name_english)));

        foreach ($legacyUserNames as $legacyId => $legacyName) {
            $branch = $branchesByName->get(strtolower(trim($legacyName)));

            if ($branch) {
                DB::table('policies')
                    ->where('branch_id', $legacyId)
                    ->update(['branch_id' => $branch->id]);
            }
        }

        $validBranchIds = DB::table('branches')->pluck('id');

        DB::table('policies')
            ->whereNotNull('branch_id')
            ->when(
                $validBranchIds->isNotEmpty(),
                fn ($query) => $query->whereNotIn('branch_id', $validBranchIds),
                fn ($query) => $query,
            )
            ->update(['branch_id' => null]);

        Schema::table('policies', function (Blueprint $table) {
            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
        });
    }
};
