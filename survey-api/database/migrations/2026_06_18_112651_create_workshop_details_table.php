<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshop_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained('workshops')->onDelete('cascade');
            $table->string('pan', 20)->nullable();
            $table->string('name_eng')->nullable();
            $table->string('name_nep')->nullable();
            $table->text('address')->nullable();
            $table->string('ward')->nullable();
            $table->string('office')->nullable();
            $table->string('effective_registration_date')->nullable();
            $table->string('trade_name_eng')->nullable();
            $table->string('trade_name_nep')->nullable();
            $table->string('main_business')->nullable();
            $table->json('pan_registration_detail')->nullable();
            $table->json('pan_tax_clearance')->nullable();
            $table->boolean('vat_pan_verified')->default(false);
            $table->timestamps();

            $table->unique(['workshop_id', 'pan']);
        });
    }

    public function rollback(): void
    {
        Schema::dropIfExists('workshop_details');
    }
};
