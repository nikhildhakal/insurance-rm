<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('support_tickets', 'screenshot_path')) {
                $table->string('screenshot_path')->nullable();
            }

            if (!Schema::hasColumn('support_tickets', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable();
            }

            if (!Schema::hasColumn('support_tickets', 'resolved_message')) {
                $table->text('resolved_message')->nullable();
            }

            if (!Schema::hasColumn('support_tickets', 'external_response')) {
                $table->json('external_response')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('support_tickets', 'external_response')) {
                $table->dropColumn('external_response');
            }

            if (Schema::hasColumn('support_tickets', 'resolved_message')) {
                $table->dropColumn('resolved_message');
            }

            if (Schema::hasColumn('support_tickets', 'resolved_at')) {
                $table->dropColumn('resolved_at');
            }

            if (Schema::hasColumn('support_tickets', 'screenshot_path')) {
                $table->dropColumn('screenshot_path');
            }
        });
    }
};
