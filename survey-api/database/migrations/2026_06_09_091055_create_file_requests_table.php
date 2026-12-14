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
        Schema::create('file_requests', function (Blueprint $table) {
            $table->id();
            $table->string('public_id')->unique();          // used in the public URL
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('email')->nullable();            // who the request is directed to
            $table->unsignedInteger('max_file_size_kb');    // per file limit in KB
            $table->unsignedSmallInteger('max_documents');  // total uploads allowed
            $table->json('allowed_extensions');             // ['pdf','docx','jpg']
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['public_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_requests');
    }
};
