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
        Schema::table('documents', function (Blueprint $table) {
             $table->foreignId('workflow_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('document_workflows')
                  ->nullOnDelete();
 
            $table->foreignId('current_workflow_step_id')
                  ->nullable()
                  ->after('workflow_id')
                  ->constrained('document_workflow_steps')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['current_workflow_step_id']);
            $table->dropForeign(['workflow_id']);
            $table->dropColumn(['current_workflow_step_id', 'workflow_id']);
        });
    }
};
