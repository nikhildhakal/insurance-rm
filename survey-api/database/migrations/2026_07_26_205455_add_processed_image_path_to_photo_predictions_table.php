<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('photo_predictions') && !Schema::hasColumn('photo_predictions', 'processed_image_path')) {
            Schema::table('photo_predictions', function (Blueprint $table) {
                $table->string('processed_image_path')->nullable()->after('confidence');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('photo_predictions') && Schema::hasColumn('photo_predictions', 'processed_image_path')) {
            Schema::table('photo_predictions', function (Blueprint $table) {
                $table->dropColumn('processed_image_path');
            });
        }
    }
};
