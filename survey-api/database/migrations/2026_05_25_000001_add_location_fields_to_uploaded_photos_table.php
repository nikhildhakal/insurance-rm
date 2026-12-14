<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uploaded_photos', function (Blueprint $table) {
            $table->dateTime('captured_at')->nullable()->after('uploaded_at');
            $table->decimal('latitude', 10, 7)->nullable()->after('captured_at');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->decimal('location_accuracy', 10, 2)->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('uploaded_photos', function (Blueprint $table) {
            $table->dropColumn(['captured_at', 'latitude', 'longitude', 'location_accuracy']);
        });
    }
};
