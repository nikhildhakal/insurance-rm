<?php

namespace App\Services;

use App\Models\DMS\Document;
use App\Models\DMS\DocumentWorkflowAssignment;
use App\Models\DMS\DocumentWorkflowTransition;
use App\Models\DMS\DocumentWorkflowAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkflowTransitionService
{
    /**
     * Execute a workflow transition on a document.
     *
     * @param  Document   $document
     * @param  int        $transitionId
     * @param  int[]      $recipientUserIds  Users to assign at the next step.
     * @param  User       $actor             The user performing the transition.
     * @param  string|null $remarks
     *
     * @throws ValidationException
     */
    public function execute(
        Document $document,
        int $transitionId,
        array $recipientUserIds,
        User $actor,
        ?string $remarks = null,
    ): void {
        DB::transaction(function () use ($document, $transitionId, $recipientUserIds, $actor, $remarks) {

            $transition = $this->resolveAndValidateTransition($document, $transitionId);

            $this->authorizeActor($document, $actor);

            if ($transition->requires_recipient) {
                $this->validateRecipients($transition, $recipientUserIds);
            }

            // 1. Close all current active assignments for this document.
            DocumentWorkflowAssignment::where('document_id', $document->id)
                ->whereNull('completed_at')
                ->update(['completed_at' => now()]);

            // 2. Write audit rows – one per recipient, or one with no to_user if final.
            $toStep = $transition->toStep;

            if ($toStep->is_final || empty($recipientUserIds)) {
                DocumentWorkflowAction::create([
                    'document_id'           => $document->id,
                    'workflow_transition_id' => $transition->id,
                    'from_step_id'          => $transition->from_step_id,
                    'to_step_id'            => $transition->to_step_id,
                    'action'                => $transition->slug,
                    'from_user_id'          => $actor->id,
                    'to_user_id'            => null,
                    'remarks'               => $remarks,
                    'acted_at'              => now(),
                ]);
            } else {
                foreach ($recipientUserIds as $recipientId) {
                    DocumentWorkflowAction::create([
                        'document_id'           => $document->id,
                        'workflow_transition_id' => $transition->id,
                        'from_step_id'          => $transition->from_step_id,
                        'to_step_id'            => $transition->to_step_id,
                        'action'                => $transition->slug,
                        'from_user_id'          => $actor->id,
                        'to_user_id'            => $recipientId,
                        'remarks'               => $remarks,
                        'acted_at'              => now(),
                    ]);
                }
            }

            // 3. Advance the document to the new step.
            $document->current_workflow_step_id = $toStep->id;

            // 4. If final step, stamp approval fields and skip creating assignments.
            if ($toStep->is_final) {
                $document->workflow_status  = 'approved';
                $document->approved_by      = $actor->id;
                $document->approved_at      = now();
                $document->approval_remarks = $remarks;
                $document->save();
                return;
            }

            $document->workflow_status = $toStep->slug; // keep legacy column in sync
            $document->save();

            // 5. Create new active assignments for each selected recipient.
            foreach ($recipientUserIds as $recipientId) {
                DocumentWorkflowAssignment::create([
                    'document_id'     => $document->id,
                    'workflow_step_id' => $toStep->id,
                    'user_id'         => $recipientId,
                    'assigned_by'     => $actor->id,
                    'assigned_at'     => now(),
                    'completed_at'    => null,
                ]);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function resolveAndValidateTransition(
        Document $document,
        int $transitionId,
    ): DocumentWorkflowTransition {
        $transition = DocumentWorkflowTransition::with(['toStep', 'roles', 'users'])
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
                'transition_id' => ['The transition cannot be executed from the document\'s current step.'],
            ]);
        }

        return $transition;
    }

    private function authorizeActor(Document $document, User $actor): void
    {
        if ($actor->hasAnyRole(['admin', 'super_admin'])) {
            return;
        }

        $isCreatorAtInitialStep =
            $document->currentStep?->is_initial &&
            $document->created_by === $actor->id;

        $isActiveAssignee = $document->activeAssignments()
            ->where('user_id', $actor->id)
            ->exists();

        if (! $isCreatorAtInitialStep && ! $isActiveAssignee) {
            throw ValidationException::withMessages([
                'actor' => ['You are not authorised to act on this document.'],
            ]);
        }
    }

    private function validateRecipients(
        DocumentWorkflowTransition $transition,
        array $recipientUserIds,
    ): void {
        if (empty($recipientUserIds)) {
            throw ValidationException::withMessages([
                'user_ids' => ['At least one recipient must be selected for this transition.'],
            ]);
        }

        $eligible = $transition->assignableUsers()->pluck('id');

        $invalid = array_diff($recipientUserIds, $eligible->toArray());

        if (! empty($invalid)) {
            throw ValidationException::withMessages([
                'user_ids' => ['One or more selected recipients are not eligible for this transition.'],
            ]);
        }
    }
}