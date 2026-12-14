<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_metadata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_photo_id')->constrained('uploaded_photos')->cascadeOnDelete();
            $table->char('sha256', 64)->index();
            $table->dateTime('taken_at')->nullable();
            $table->decimal('gps_latitude', 10, 8)->nullable();
            $table->decimal('gps_longitude', 11, 8)->nullable();
            $table->string('camera_make')->nullable();
            $table->string('camera_model')->nullable();
            $table->string('software')->nullable();
            $table->boolean('ai_flagged')->default(false);
            $table->foreignId('duplicate_of')->nullable()->constrained('uploaded_photos')->nullOnDelete();
            $table->json('raw_exif')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_metadata');
    }
};
