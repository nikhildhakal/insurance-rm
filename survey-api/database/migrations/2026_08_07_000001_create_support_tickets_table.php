<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_tickets')) {
            return;
        }

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ticket_number')->nullable()->unique();
            $table->string('issue_type', 32);
            $table->string('subject', 150);
            $table->text('description');
            $table->json('browser_info')->nullable();
            $table->string('page_url', 2048)->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolved_message')->nullable();
            $table->json('external_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
