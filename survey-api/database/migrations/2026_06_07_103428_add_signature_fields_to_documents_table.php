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
            $table->string('signature_path')->nullable()->after('file_path');
            $table->enum('signature_type', ['drawn', 'uploaded'])->nullable()->after('signature_path');
            $table->text('signature_remarks')->nullable()->after('signature_type');
            $table->foreignId('signed_by')->nullable()->constrained('users')->after('signature_remarks');
            $table->timestamp('signed_at')->nullable()->after('signed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['signature_path', 'signature_type', 'signature_remarks', 'signed_by', 'signed_at']);
        });
    }
};
