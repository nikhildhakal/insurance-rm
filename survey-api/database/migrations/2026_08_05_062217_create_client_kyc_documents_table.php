<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_kyc_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->enum('id_type', ['citizenship', 'nid', 'passport'])->nullable();
            $table->string('id_document_path')->nullable();
            $table->string('personal_photo_path')->nullable();
            $table->string('registration_certificate_path')->nullable();
            $table->enum('registration_type', ['pan', 'vat'])->nullable();
            $table->string('registration_photo_path')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('client_kyc_documents');
    }
};
