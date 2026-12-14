<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            if (!Schema::hasColumn('policies', 'rejection_remarks')) {
                $table->text('rejection_remarks')->nullable();
            }

            if (!Schema::hasColumn('policies', 'rejected_by')) {
                $table->unsignedBigInteger('rejected_by')->nullable();
            }

            if (!Schema::hasColumn('policies', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $columns = array_filter(['rejection_remarks', 'rejected_by', 'rejected_at'],
                fn (string $column) => Schema::hasColumn('policies', $column));
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
