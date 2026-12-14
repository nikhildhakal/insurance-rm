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
        // Roles eligible to receive a document at the destination step of a transition.
        Schema::create('document_workflow_transition_roles', function (Blueprint $table) {
            $table->foreignId('transition_id')
                  ->constrained('document_workflow_transitions')
                  ->cascadeOnDelete();
            // References Spatie roles table.
            $table->foreignId('role_id')
                  ->constrained('roles')
                  ->cascadeOnDelete();
 
            $table->primary(['transition_id', 'role_id']);
        });
 
        // Specific users explicitly eligible for a transition, independent of their role.
        Schema::create('document_workflow_transition_users', function (Blueprint $table) {
            $table->foreignId('transition_id')
                  ->constrained('document_workflow_transitions')
                  ->cascadeOnDelete();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
 
            $table->primary(['transition_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_workflow_transition_users');
        Schema::dropIfExists('document_workflow_transition_roles');
    }
};
