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
            $table->boolean('tamper_checked')->default(false)->after('uploaded_at');
            $table->boolean('tamper_detected')->nullable()->after('tamper_checked');
            $table->json('tamper_reasons')->nullable()->after('tamper_detected');
            $table->json('exif_data')->nullable()->after('tamper_reasons');
            $table->timestamp('tamper_checked_at')->nullable()->after('exif_data');
        });
    }

    public function down(): void
    {
        Schema::table('uploaded_documents', function (Blueprint $table) {
            $table->dropColumn(['tamper_checked', 'tamper_detected', 'tamper_reasons', 'exif_data', 'tamper_checked_at']);
        });
    }
};
