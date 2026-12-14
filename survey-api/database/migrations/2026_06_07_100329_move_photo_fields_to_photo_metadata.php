<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add new columns to photo_metadata
        Schema::table('photo_metadata', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('uploaded_photo_id');
            $table->string('file_path')->nullable()->after('original_name');
            $table->string('file_type')->nullable()->after('file_path');
            $table->bigInteger('file_size')->nullable()->after('file_type');
            $table->integer('image_width')->nullable()->after('file_size');
            $table->integer('image_height')->nullable()->after('image_width');
            $table->integer('sort_order')->nullable()->after('image_height');
            $table->timestamp('uploaded_at')->nullable()->after('sort_order');
            $table->timestamp('captured_at')->nullable()->after('uploaded_at');
            $table->decimal('latitude', 10, 7)->nullable()->after('captured_at');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->decimal('location_accuracy', 8, 2)->nullable()->after('longitude');
            $table->string('place_name')->nullable()->after('location_accuracy');
        });

        // Copy existing data from uploaded_photos to photo_metadata
        DB::statement('
        UPDATE photo_metadata pm
        JOIN uploaded_photos up ON up.id = pm.uploaded_photo_id
        SET
            pm.original_name = up.original_name,
            pm.file_path = up.file_path,
            pm.file_type = up.file_type,
            pm.file_size = up.file_size,
            pm.image_width = up.image_width,
            pm.image_height = up.image_height,
            pm.sort_order = up.sort_order,
            pm.uploaded_at = up.uploaded_at,
            pm.captured_at = up.captured_at,
            pm.latitude = up.latitude,
            pm.longitude = up.longitude,
            pm.location_accuracy = up.location_accuracy,
            pm.place_name = up.place_name
    ');

        // Drop moved columns from uploaded_photos
        Schema::table('uploaded_photos', function (Blueprint $table) {
            $table->dropColumn([
                'file_type',
                'file_size',
                'image_width',
                'image_height',
                'sort_order',
                'uploaded_at',
                'captured_at',
                'latitude',
                'longitude',
                'location_accuracy',
                'place_name',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('uploaded_photos', function (Blueprint $table) {
            $table->string('file_type')->nullable();
            $table->bigInteger('file_size')->nullable();
            $table->integer('image_width')->nullable();
            $table->integer('image_height')->nullable();
            $table->integer('sort_order')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('location_accuracy', 8, 2)->nullable();
            $table->string('place_name')->nullable();
        });

        Schema::table('photo_metadata', function (Blueprint $table) {
            $table->dropColumn([
                'original_name',
                'file_path',
                'file_type',
                'file_size',
                'image_width',
                'image_height',
                'sort_order',
                'uploaded_at',
                'captured_at',
                'latitude',
                'longitude',
                'location_accuracy',
                'place_name',
            ]);
        });
    }
};
