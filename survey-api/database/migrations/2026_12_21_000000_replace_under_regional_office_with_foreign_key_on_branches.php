<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->foreignId('regional_office_id')
                ->nullable()
                ->after('type_of_branch')
                ->constrained('regional_offices')
                ->nullOnDelete();
        });

        // Keep any legacy free-text office names that are not yet in the lookup table.
        $legacyNames = DB::table('branches')
            ->whereNotNull('under_regional_office')
            ->where('under_regional_office', '!=', '')
            ->distinct()
            ->pluck('under_regional_office');

        $existingNames = DB::table('regional_offices')->pluck('name');

        $missing = $legacyNames->diff($existingNames)->unique()->values();

        if ($missing->isNotEmpty()) {
            DB::table('regional_offices')->insert($missing->map(fn ($name) => [
                'name' => $name, 'created_at' => now(), 'updated_at' => now(),
            ])->all());
        }

        $officeIds = DB::table('regional_offices')->pluck('id', 'name');

        foreach ($legacyNames as $name) {
            DB::table('branches')
                ->where('under_regional_office', $name)
                ->update(['regional_office_id' => $officeIds[$name]]);
        }

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('under_regional_office');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('under_regional_office')->nullable()->after('type_of_branch');
        });

        DB::table('branches')
            ->whereNotNull('regional_office_id')
            ->get(['id', 'regional_office_id'])
            ->each(function ($branch) {
                $name = DB::table('regional_offices')->where('id', $branch->regional_office_id)->value('name');

                DB::table('branches')->where('id', $branch->id)->update(['under_regional_office' => $name]);
            });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('regional_office_id');
        });
    }
};
