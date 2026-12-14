<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('document_type')->default('file')->after('public_id')->index();
            $table->string('file_path')->nullable()->change();
            $table->string('mime_type', 255)->nullable()->change();
        });

        Schema::create('document_transition_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('workflow_transition_id')->nullable()
                ->constrained('document_workflow_transitions')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('acted_at')->useCurrent();
            $table->timestamps();

            $table->index(['document_id', 'acted_at']);
        });

        Schema::table('document_workflow_actions', function (Blueprint $table) {
            $table->foreignId('transition_event_id')->nullable()->after('document_id')
                ->constrained('document_transition_events')->nullOnDelete();
        });

        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('transition_event_id')->nullable()
                ->constrained('document_transition_events')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 255)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();

            $table->index(['document_id', 'transition_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');

        Schema::table('document_workflow_actions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transition_event_id');
        });

        Schema::dropIfExists('document_transition_events');

        // File columns were mandatory before memo support. Memo rows cannot be
        // represented after rollback, so remove only those feature-owned rows.
        DB::table('documents')->where('document_type', 'memo')->delete();

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['document_type']);
            $table->dropColumn('document_type');
            $table->string('file_path')->nullable(false)->change();
            $table->string('mime_type', 255)->nullable(false)->change();
        });
    }
};
