<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claim_submit_revert_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('claim_id')->index();
            $table->unsignedBigInteger('submitted_by')->nullable()->index();
            $table->string('submitted_by_role', 50)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reverted_at')->nullable();
            $table->text('reverted_reason')->nullable();
            $table->timestamps();

            $table->foreign('claim_id')->references('id')->on('claims')->onDelete('cascade');
            $table->foreign('submitted_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_submit_revert_logs');
    }
};

