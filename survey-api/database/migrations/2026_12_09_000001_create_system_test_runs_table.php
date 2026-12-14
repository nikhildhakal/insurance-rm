<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_test_runs')) {
            return;
        }
        Schema::create('system_test_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20)->default('queued');
            $table->string('step')->nullable();
            $table->boolean('keep_records')->default(false);
            $table->longText('results')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_test_runs');
    }
};
