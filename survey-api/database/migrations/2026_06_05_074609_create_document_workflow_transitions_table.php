<?php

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
        Schema::create('document_workflow_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')
                  ->constrained('document_workflows')
                  ->cascadeOnDelete();
            $table->foreignId('from_step_id')
                  ->constrained('document_workflow_steps')
                  ->cascadeOnDelete();
            $table->foreignId('to_step_id')
                  ->constrained('document_workflow_steps')
                  ->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            // When true, the actor must select at least one recipient for the next step.
            // False is typically only used for final transitions where no assignee is needed.
            $table->boolean('requires_recipient')->default(true);
            $table->timestamps();
            $table->softDeletes();
 
            $table->unique(['workflow_id', 'slug']);
            $table->index(['workflow_id', 'from_step_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_workflow_transitions');
    }
};
