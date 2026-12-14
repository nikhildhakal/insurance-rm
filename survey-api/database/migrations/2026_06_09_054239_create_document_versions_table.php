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
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')
                ->constrained('documents')
                ->cascadeOnDelete();
            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->cascadeOnDelete();

            // Version numbering — major.minor e.g. 1.0, 1.1, 2.0
            $table->unsignedSmallInteger('major')->default(1);
            $table->unsignedSmallInteger('minor')->default(0);

            // File snapshot at this version
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();

            // Why this version was created
            $table->string('change_summary')->nullable();

            // Whether this is the version currently served
            $table->boolean('is_current')->default(false);

            $table->timestamps();

            $table->index(['document_id', 'is_current']);
            $table->index(['document_id', 'major', 'minor']);
            $table->unique(['document_id', 'major', 'minor']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
