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
            $table->string('receipt_upload')->nullable()->after('file_path');
            $table->text('receipt_remark')->nullable()->after('receipt_upload');
            $table->date('receipt_uploaded_date')->nullable()->after('receipt_remark');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uploaded_documents', function (Blueprint $table) {
            $table->dropColumn(['receipt_upload', 'receipt_remark', 'receipt_uploaded_date']);
        });
    }
};

