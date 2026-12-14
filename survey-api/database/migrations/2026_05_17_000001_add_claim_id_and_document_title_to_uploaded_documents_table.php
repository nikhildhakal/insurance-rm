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
        Schema::table('uploaded_documents', function (Blueprint $table) {
            $table->foreignId('claim_id')->nullable()->after('client_id')->constrained('claims')->nullOnDelete();
            $table->string('document_title')->nullable()->after('original_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uploaded_documents', function (Blueprint $table) {
            $table->dropForeign(['claim_id']);
            $table->dropColumn(['claim_id', 'document_title']);
        });
    }
};
