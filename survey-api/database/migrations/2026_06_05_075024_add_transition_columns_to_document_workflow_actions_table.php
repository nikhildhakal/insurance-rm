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
        Schema::table('document_workflow_actions', function (Blueprint $table) {
            $table->foreignId('workflow_transition_id')
                  ->nullable()
                  ->after('document_id')
                  ->constrained('document_workflow_transitions')
                  ->nullOnDelete();
 
            $table->foreignId('from_step_id')
                  ->nullable()
                  ->after('workflow_transition_id')
                  ->constrained('document_workflow_steps')
                  ->nullOnDelete();
 
            $table->foreignId('to_step_id')
                  ->nullable()
                  ->after('from_step_id')
                  ->constrained('document_workflow_steps')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_workflow_actions', function (Blueprint $table) {
            $table->dropForeign(['to_step_id']);
            $table->dropForeign(['from_step_id']);
            $table->dropForeign(['workflow_transition_id']);
            $table->dropColumn(['to_step_id', 'from_step_id', 'workflow_transition_id']);
        });
    }
};
