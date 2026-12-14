<?php

use App\Models\DMS\Document;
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
            $table->string('workflow_status')->default(Document::STATUS_DRAFT)->after('file_size');
            $table->foreignId('approved_by')->nullable()->after('deleted_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('approval_remarks')->nullable()->after('approved_at');
        });

        Schema::create('document_workflow_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('action');
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('acted_at')->useCurrent();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['document_id', 'action']);
            $table->index(['to_user_id', 'action']);
            $table->index(['from_user_id', 'action']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_workflow_actions');

        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn([
                'workflow_status',
                'approved_by',
                'approved_at',
                'approval_remarks',
            ]);
        });
    }
};
