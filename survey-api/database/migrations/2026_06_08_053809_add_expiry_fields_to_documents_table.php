<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // Expiry
            $table->date('expires_at')->nullable()->after('approval_remarks');
            $table->boolean('is_expired')->default(false)->after('expires_at');  // cached flag, updated by scheduler

            // Archive
            $table->boolean('is_archived')->default(false)->after('is_expired');
            $table->foreignId('archived_by')->nullable()->after('is_archived')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->after('archived_by');
            $table->string('archive_reason')->nullable()->after('archived_at');

            // Remove from archive (restore)
            $table->foreignId('unarchived_by')->nullable()->after('archive_reason')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('unarchived_at')->nullable()->after('unarchived_by');

            $table->index('is_archived');
            $table->index('is_expired');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            //
        });
    }
};
