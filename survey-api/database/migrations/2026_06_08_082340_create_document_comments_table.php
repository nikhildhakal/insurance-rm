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
        Schema::create('document_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')
                ->constrained('documents')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Threaded replies — null means top-level comment
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('document_comments')
                ->cascadeOnDelete();

            $table->text('body');

            // Soft edit tracking — keeps original visible if needed
            $table->text('edited_body')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->foreignId('edited_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Soft delete so audit trail is preserved
            $table->softDeletes();
            $table->foreignId('deleted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['document_id', 'parent_id']);  // fetch top-level + thread lookup
            $table->index(['document_id', 'created_at']); // chronological feed
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_comments');
    }
};
