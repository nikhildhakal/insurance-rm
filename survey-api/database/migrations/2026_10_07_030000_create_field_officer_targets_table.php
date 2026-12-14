<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_officer_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_officer_id')->constrained('field_officers')->cascadeOnDelete();
            $table->string('fiscal_year', 20);
            $table->json('targets');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['field_officer_id', 'fiscal_year'], 'field_officer_target_scope_unique');
        });
    }

    public function down(): void { Schema::dropIfExists('field_officer_targets'); }
};
