<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use App\Models\DMS\DocumentWorkflow;
use App\Models\DMS\DocumentWorkflowTransition;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentWorkflowController extends Controller
{
    public function __construct(
        protected DocumentWorkflowService $documentWorkflowService,
    ) {}

    // GET /documents/{document}/available-transitions
    public function availableTransitions(Document $document): JsonResponse
    {
        $transitions = $this->documentWorkflowService->availableTransitions(
            $document,
            auth()->user()
        );

        return response()->json($transitions);
    }

    // GET /transitions/{transition}/assignable-users
    public function assignableUsers(DocumentWorkflowTransition $transition): JsonResponse
    {
        $users = $this->documentWorkflowService->assignableUsers($transition);
        $roles = $transition->roles()
            ->select('roles.id', 'roles.name', 'roles.display_name')
            ->orderByRaw('COALESCE(roles.display_name, roles.name)')
            ->get()
            ->map(function ($role) use ($users) {
                $roleUsers = $users
                    ->filter(fn ($user) => $user->roles->contains('id', $role->id))
                    ->values();

                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'display_name' => $role->display_name ?: str($role->name)->replace('_', ' ')->title(),
                    'user_ids' => $roleUsers->pluck('id')->values(),
                ];
            })
            ->values();

        $specificUsers = $transition->users()
            ->select('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->get();

        return response()->json([
            // Keep data for existing document workflow consumers.
            'data' => $users,
            'roles' => $roles,
            'specific_users' => $specificUsers,
        ]);
    }

    // POST /documents/{document}/apply-workflow
    public function applyWorkflow(Request $request, Document $document): JsonResponse
    {
        if ($document->workflow_id) {
            return response()->json(['message' => 'A workflow is already applied to this document.'], 422);
        }

        $data = $request->validate([
            'workflow_id' => ['required', 'integer', Rule::exists('document_workflows', 'id')
                ->where('is_active', true)
                ->where('is_draft', false)],
        ]);

        $workflow = DocumentWorkflow::findOrFail($data['workflow_id']);
        $this->documentWorkflowService->applyToDocument($document, $workflow);

        return response()->json($document->fresh(['workflow', 'currentStep', 'activeAssignments']));
    }

    // POST /documents/{document}/transition
    public function transition(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'transition_id' => ['required', 'integer', 'exists:document_workflow_transitions,id'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:51200'],
        ]);

        if ($request->hasFile('attachments') && $document->document_type !== Document::TYPE_MEMO) {
            return response()->json([
                'message' => 'Transition attachments are currently supported for memos only.',
            ], 422);
        }

        $this->documentWorkflowService->transition(
            $document,
            $data['transition_id'],
            $data['user_ids'] ?? [],
            auth()->user(),
            $data['remarks'] ?? null,
            $request->file('attachments', []),
        );

        return response()->json($document->fresh([
            'category',
            'creator',
            'modifier',
            'deleter',
            'approvedBy',
            'workflow',
            'workflowActions.fromUser',
            'workflowActions.toUser',
            'currentStep',
            'activeAssignments.assignee',
            'attachments.uploadedBy',
            'transitionEvents.actor',
            'transitionEvents.transition',
            'transitionEvents.actions.toUser',
            'transitionEvents.attachments.uploadedBy',
        ]));
    }
}
