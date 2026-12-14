<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('no_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('surveyor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('damage_id')->nullable()->constrained('damage_types')->nullOnDelete();
            $table->string('claim_type')->default('No Claim');
            $table->string('insurer');
            $table->string('ac')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
            $table->index('surveyor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('no_claims');
    }
};
