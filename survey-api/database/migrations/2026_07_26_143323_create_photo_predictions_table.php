<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('photo_predictions')) {
            return;
        }

        Schema::create('photo_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_id')->constrained('uploaded_photos')->onDelete('cascade');
            $table->string('label')->nullable();          // e.g. "edited", "authentic"
            $table->decimal('confidence', 6, 4)->nullable(); // e.g. 0.9800
            $table->string('processed_image_path')->nullable();
            $table->json('raw_response')->nullable();      // full API payload, for safety
            $table->string('status')->default('pending');  // pending | success | failed
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_predictions');
    }
};
