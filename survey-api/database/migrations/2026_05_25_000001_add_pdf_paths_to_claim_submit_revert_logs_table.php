<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_submit_revert_logs', function (Blueprint $table) {
            $table->string('report_pdf_path')->nullable()->after('reverted_reason');
            $table->string('annex_pdf_path')->nullable()->after('report_pdf_path');
            $table->string('photos_pdf_path')->nullable()->after('annex_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('claim_submit_revert_logs', function (Blueprint $table) {
            $table->dropColumn(['report_pdf_path', 'annex_pdf_path', 'photos_pdf_path']);
        });
    }
};

