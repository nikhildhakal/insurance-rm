<?php

namespace Tests\Feature;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentCategory;
use App\Models\DMS\DocumentWorkflow;
use App\Models\DMS\DocumentWorkflowAction;
use App\Models\DMS\DocumentWorkflowStep;
use App\Models\DMS\DocumentWorkflowTransition;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DmsMemoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_memo_can_be_created_and_forwarded_with_attachments(): void
    {
        Storage::fake('public');

        $sender = User::factory()->create(['created_by' => null]);
        $recipient = User::factory()->create(['created_by' => $sender->id]);
        $this->grant($sender, ['view document', 'create document']);
        $this->grant($recipient, ['view document']);

        $category = DocumentCategory::create([
            'name' => 'Internal',
            'description' => 'Internal documents',
        ]);
        $workflow = DocumentWorkflow::create([
            'name' => 'Memo review',
            'description' => 'Memo test workflow',
            'is_active' => true,
            'is_draft' => false,
        ]);
        $draft = DocumentWorkflowStep::create([
            'workflow_id' => $workflow->id,
            'name' => 'Draft',
            'slug' => 'draft',
            'position' => 1,
            'is_initial' => true,
            'is_final' => false,
        ]);
        $review = DocumentWorkflowStep::create([
            'workflow_id' => $workflow->id,
            'name' => 'Review',
            'slug' => 'review',
            'position' => 2,
            'is_initial' => false,
            'is_final' => false,
        ]);
        $transition = DocumentWorkflowTransition::create([
            'workflow_id' => $workflow->id,
            'from_step_id' => $draft->id,
            'to_step_id' => $review->id,
            'name' => 'Send for review',
            'slug' => 'send-for-review',
            'requires_recipient' => true,
        ]);
        $transition->users()->attach($recipient->id);

        Sanctum::actingAs($sender);
        $createResponse = $this->post('/api/document-management/memos', [
            'category_id' => $category->id,
            'subject' => 'Quarterly review',
            'body' => 'Please review the attached supporting note.',
            'workflow_id' => $workflow->id,
            'attachments' => [UploadedFile::fake()->create('original.pdf', 100, 'application/pdf')],
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('document_type', Document::TYPE_MEMO)
            ->assertJsonCount(1, 'attachments');

        $memoId = $createResponse->json('public_id');
        $this->post("/api/document-management/documents/{$memoId}/transition", [
            'transition_id' => $transition->id,
            'user_ids' => [$recipient->id],
            'remarks' => 'Please review.',
            'attachments' => [UploadedFile::fake()->create('forwarding-note.txt', 10, 'text/plain')],
        ])->assertOk()
            ->assertJsonCount(1, 'transition_events')
            ->assertJsonCount(1, 'transition_events.0.attachments');

        Sanctum::actingAs($recipient);
        $this->getJson('/api/document-management/memos?box=inbox')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Quarterly review']);
    }

    public function test_memo_draft_operations_are_audited_without_marking_it_sent(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['created_by' => null]);
        $this->grant($user, ['view document', 'create document']);
        $category = DocumentCategory::create([
            'name' => 'Internal',
            'description' => 'Internal documents',
        ]);

        Sanctum::actingAs($user);
        $createResponse = $this->post('/api/document-management/memos', [
            'category_id' => $category->id,
            'subject' => 'Draft memo',
            'body' => 'Initial body.',
            'attachments' => [UploadedFile::fake()->create('brief.txt', 10, 'text/plain')],
        ])->assertCreated();

        $memoId = $createResponse->json('public_id');
        $attachmentId = $createResponse->json('attachments.0.public_id');

        $this->getJson('/api/document-management/memos?box=draft')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Draft memo']);
        $this->getJson('/api/document-management/memos?box=sent')
            ->assertOk()
            ->assertJsonCount(0);

        $this->putJson("/api/document-management/memos/{$memoId}", [
            'category_id' => $category->id,
            'subject' => 'Updated draft memo',
            'body' => 'Updated body.',
        ])->assertOk();

        $this->get("/api/document-management/memos/{$memoId}/attachments/{$attachmentId}")
            ->assertOk();
        $this->deleteJson("/api/document-management/memos/{$memoId}/attachments/{$attachmentId}")
            ->assertOk();
        $this->deleteJson("/api/document-management/memos/{$memoId}")
            ->assertOk();

        $this->getJson('/api/document-management/audit-trails')
            ->assertOk()
            ->assertJsonFragment(['action' => DocumentWorkflowAction::ACTION_MEMO_CREATED])
            ->assertJsonFragment(['action' => DocumentWorkflowAction::ACTION_MEMO_UPDATED])
            ->assertJsonFragment(['action' => DocumentWorkflowAction::ACTION_MEMO_ATTACHMENT_DOWNLOADED])
            ->assertJsonFragment(['action' => DocumentWorkflowAction::ACTION_MEMO_ATTACHMENT_REMOVED])
            ->assertJsonFragment(['action' => DocumentWorkflowAction::ACTION_MEMO_DELETED])
            ->assertJsonFragment(['document_type' => Document::TYPE_MEMO]);
    }

    /** @param array<int, string> $permissions */
    private function grant(User $user, array $permissions): void
    {
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'sanctum']);
        }

        $user->givePermissionTo($permissions);
    }
}
