<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveyor_limits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('claim_type_id');
            $table->decimal('limit_from', 15, 2);
            $table->decimal('limit_to', 15, 2);
            $table->timestamps();

            $table->index('user_id');
            $table->index('claim_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surveyor_limits');
    }
};
