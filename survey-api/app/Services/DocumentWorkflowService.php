<?php

namespace App\Services;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentTransitionEvent;
use App\Models\DMS\DocumentWorkflow;
use App\Models\DMS\DocumentWorkflowAssignment;
use App\Models\DMS\DocumentWorkflowTransition;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentWorkflowService
{
    public function __construct(
        protected DocumentAttachmentService $attachmentService,
    ) {}

    // -------------------------------------------------------------------------
    // Apply workflow to a newly created document
    // -------------------------------------------------------------------------

    /**
     * Called inside the document store transaction after the document is created.
     * Sets the initial step and creates the first assignment for the creator.
     */
    public function applyToDocument(Document $document, DocumentWorkflow $workflow): void
    {
        $initialStep = $workflow->steps()->where('is_initial', true)->first();

        if (! $initialStep) {
            throw ValidationException::withMessages([
                'workflow_id' => ['The selected workflow has no initial step defined.'],
            ]);
        }

        $document->update([
            'workflow_id' => $workflow->id,
            'current_workflow_step_id' => $initialStep->id,
            'workflow_status' => $initialStep->slug,
        ]);

        // Creator is the initial assignee so they can execute the first transition
        DocumentWorkflowAssignment::create([
            'document_id' => $document->id,
            'workflow_step_id' => $initialStep->id,
            'user_id' => $document->created_by,
            'assigned_by' => $document->created_by,
            'assigned_at' => now(),
            'completed_at' => null,
        ]);
    }

    // -------------------------------------------------------------------------
    // Runtime — available transitions for the current actor
    // -------------------------------------------------------------------------

    /**
     * Returns transitions the given user can currently execute on the document.
     */
    public function availableTransitions(Document $document, User $actor): Collection
    {
        if (! $document->current_workflow_step_id) {
            return collect();
        }

        // Final step — nothing left to do
        if ($document->currentStep?->is_final) {
            return collect();
        }

        if (! $this->canAct($document, $actor)) {
            return collect();
        }

        return DocumentWorkflowTransition::with(['toStep', 'roles', 'users'])
            ->where('workflow_id', $document->workflow_id)
            ->where('from_step_id', $document->current_workflow_step_id)
            ->get();
    }

    /**
     * Returns users eligible to receive the document for a given transition.
     */
    public function assignableUsers(DocumentWorkflowTransition $transition): \Illuminate\Database\Eloquent\Collection
    {
        return $transition->assignableUsers();
    }

    // -------------------------------------------------------------------------
    // Execute a transition
    // -------------------------------------------------------------------------

    public function transition(
        Document $document,
        int $transitionId,
        array $recipientUserIds,
        User $actor,
        ?string $remarks = null,
        array $attachments = [],
    ): void {
        $storedPaths = [];

        try {
            DB::transaction(function () use ($document, $transitionId, $recipientUserIds, $actor, $remarks, $attachments, &$storedPaths) {

                // Serialize transitions for the shared document state so two
                // recipients cannot advance the same workflow step concurrently.
                Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
                $document->refresh();

                $transition = $this->resolveTransition($document, $transitionId);

                $this->authorizeActor($document, $actor);

                if ($transition->requires_recipient) {
                    $this->validateRecipients($transition, $recipientUserIds);
                }

                $toStep = $transition->toStep;
                $attachmentCount = count($attachments);
                $attachmentNote = $attachmentCount
                    ? $attachmentCount.' forwarding '.($attachmentCount === 1 ? 'attachment' : 'attachments').' added'
                    : null;
                $auditRemarks = implode(' | ', array_filter([$remarks, $attachmentNote]));

                $event = DocumentTransitionEvent::create([
                    'document_id' => $document->id,
                    'workflow_transition_id' => $transition->id,
                    'actor_id' => $actor->id,
                    'remarks' => $remarks,
                    'acted_at' => now(),
                ]);

                // 1. Close all active assignments for this document
                DocumentWorkflowAssignment::where('document_id', $document->id)
                    ->whereNull('completed_at')
                    ->update(['completed_at' => now()]);

                // 2. Write audit rows
                if ($toStep->is_final || empty($recipientUserIds)) {
                    $document->workflowActions()->create([
                        'transition_event_id' => $event->id,
                        'workflow_transition_id' => $transition->id,
                        'from_step_id' => $transition->from_step_id,
                        'to_step_id' => $transition->to_step_id,
                        'action' => $transition->slug,
                        'from_user_id' => $actor->id,
                        'to_user_id' => null,
                        'remarks' => $auditRemarks ?: null,
                        'acted_at' => now(),
                    ]);
                } else {
                    foreach ($recipientUserIds as $recipientId) {
                        $document->workflowActions()->create([
                            'transition_event_id' => $event->id,
                            'workflow_transition_id' => $transition->id,
                            'from_step_id' => $transition->from_step_id,
                            'to_step_id' => $transition->to_step_id,
                            'action' => $transition->slug,
                            'from_user_id' => $actor->id,
                            'to_user_id' => $recipientId,
                            'remarks' => $auditRemarks ?: null,
                            'acted_at' => now(),
                        ]);
                    }
                }

                foreach ($attachments as $file) {
                    $attachment = $this->attachmentService->store($document, $file, $actor, $event);
                    $storedPaths[] = $attachment->file_path;
                }

                // 3. Advance to new step
                $document->current_workflow_step_id = $toStep->id;
                $document->workflow_status = $toStep->slug;
                $document->modified_by = $actor->id;

                // 4. Final step — stamp approval, no new assignments
                if ($toStep->is_final) {
                    $document->approved_by = $actor->id;
                    $document->approved_at = now();
                    $document->approval_remarks = $remarks;
                    $document->save();

                    return;
                }

                $document->save();

                // 5. Create new active assignments
                foreach ($recipientUserIds as $recipientId) {
                    DocumentWorkflowAssignment::create([
                        'document_id' => $document->id,
                        'workflow_step_id' => $toStep->id,
                        'user_id' => $recipientId,
                        'assigned_by' => $actor->id,
                        'assigned_at' => now(),
                        'completed_at' => null,
                    ]);
                }
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($storedPaths);
            throw $error;
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function canAct(Document $document, User $actor): bool
    {
        if ($actor->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        // Creator can act at the initial step
        if ($document->currentStep?->is_initial && $document->created_by === $actor->id) {
            return true;
        }

        // Active assignee at the current step
        return DocumentWorkflowAssignment::where('document_id', $document->id)
            ->where('user_id', $actor->id)
            ->whereNull('completed_at')
            ->exists();
    }

    private function resolveTransition(Document $document, int $transitionId): DocumentWorkflowTransition
    {
        $transition = DocumentWorkflowTransition::with('toStep')
            ->find($transitionId);

        if (! $transition) {
            throw ValidationException::withMessages([
                'transition_id' => ['The selected transition does not exist.'],
            ]);
        }

        if ($transition->workflow_id !== $document->workflow_id) {
            throw ValidationException::withMessages([
                'transition_id' => ['The transition does not belong to this document\'s workflow.'],
            ]);
        }

        if ($transition->from_step_id !== $document->current_workflow_step_id) {
            throw ValidationException::withMessages([
                'transition_id' => ['This transition cannot be executed from the document\'s current step.'],
            ]);
        }

        return $transition;
    }

    private function authorizeActor(Document $document, User $actor): void
    {
        if (! $this->canAct($document, $actor)) {
            throw ValidationException::withMessages([
                'actor' => ['You are not authorised to act on this document.'],
            ]);
        }
    }

    private function validateRecipients(DocumentWorkflowTransition $transition, array $recipientUserIds): void
    {
        if (empty($recipientUserIds)) {
            throw ValidationException::withMessages([
                'user_ids' => ['At least one recipient must be selected for this transition.'],
            ]);
        }

        $eligibleIds = $transition->assignableUsers()->pluck('id');
        $invalid = array_diff($recipientUserIds, $eligibleIds->toArray());

        if (! empty($invalid)) {
            throw ValidationException::withMessages([
                'user_ids' => ['One or more selected recipients are not eligible for this transition.'],
            ]);
        }
    }
}
