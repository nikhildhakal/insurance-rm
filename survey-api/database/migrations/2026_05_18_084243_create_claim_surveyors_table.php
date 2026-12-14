<?php

use App\Models\Claim;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('claim_surveyors', function (Blueprint $table) {
            $table->id();
              $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();  // surveyor is a User
            $table->string('role')->nullable();  // e.g. 'lead', 'assistant' — optional but useful
            $table->timestamps();
            $table->unique(['claim_id', 'user_id']);

        });
        Claim::whereNotNull('assigned_surveyor_id')->each(function ($claim) {
            $claim->surveyors()->syncWithoutDetaching([
                $claim->assigned_surveyor_id => ['role' => 'lead']
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claim_surveyors');
    }
};
