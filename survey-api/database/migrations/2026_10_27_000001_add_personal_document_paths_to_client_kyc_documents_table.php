<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_kyc_documents', function (Blueprint $table) {
            $table->string('nid_document_path')->nullable();
            $table->string('citizenship_document_path')->nullable();
            $table->string('passport_document_path')->nullable();
            $table->string('pan_document_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('client_kyc_documents', function (Blueprint $table) {
            $table->dropColumn(['nid_document_path', 'citizenship_document_path', 'passport_document_path', 'pan_document_path']);
        });
    }
};
