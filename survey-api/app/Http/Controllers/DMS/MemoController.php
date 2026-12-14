<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\Document;
use App\Models\DMS\DocumentAttachment;
use App\Models\DMS\DocumentWorkflow;
use App\Models\DMS\DocumentWorkflowAction;
use App\Models\User;
use App\Services\DocumentAttachmentService;
use App\Services\DocumentWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MemoController extends Controller
{
    public function __construct(
        protected DocumentWorkflowService $workflowService,
        protected DocumentAttachmentService $attachmentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'box' => ['nullable', Rule::in(['inbox', 'sent', 'draft'])],
        ]);

        $box = $data['box'] ?? 'inbox';
        $userId = $request->user()->id;

        $query = Document::query()
            ->active()
            ->where('document_type', Document::TYPE_MEMO)
            ->with(['category:id,name', 'creator:id,name', 'currentStep:id,name,slug,is_final'])
            ->withCount('allAttachments');

        match ($box) {
            'draft' => $query->where('created_by', $userId)
                ->whereDoesntHave('transitionEvents'),
            'sent' => $query->whereHas('transitionEvents', fn (Builder $events) => $events->where('actor_id', $userId)),
            default => $query->whereHas('activeAssignments', fn (Builder $assignments) => $assignments->where('user_id', $userId))
                ->whereHas('transitionEvents'),
        };

        return response()->json($query->latest('updated_at')->get());
    }

    public function workflows(): JsonResponse
    {
        return response()->json(
            DocumentWorkflow::active()
                ->with(['steps:id,workflow_id,name,slug,position,is_initial,is_final'])
                ->withCount('steps')
                ->orderBy('name')
                ->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateMemo($request);
        $storedPaths = [];

        try {
            $memo = DB::transaction(function () use ($request, $data, &$storedPaths): Document {
                $user = $request->user();
                $memo = Document::create([
                    'document_type' => Document::TYPE_MEMO,
                    'category_id' => $data['category_id'],
                    'name' => $data['subject'],
                    'description' => $data['body'],
                    'file_path' => null,
                    'mime_type' => null,
                    'file_size' => 0,
                    'created_by' => $user->id,
                    'modified_by' => $user->id,
                ]);

                if (! empty($data['workflow_id'])) {
                    $workflow = DocumentWorkflow::active()->findOrFail($data['workflow_id']);
                    $this->workflowService->applyToDocument($memo, $workflow);
                }

                foreach ($request->file('attachments', []) as $file) {
                    $attachment = $this->attachmentService->store($memo, $file, $user);
                    $storedPaths[] = $attachment->file_path;
                }

                $attachmentCount = count($request->file('attachments', []));
                $this->recordAudit(
                    $memo,
                    $user,
                    DocumentWorkflowAction::ACTION_MEMO_CREATED,
                    'Memo draft created'.$this->attachmentCountSuffix($attachmentCount),
                );

                return $memo;
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($storedPaths);
            throw $error;
        }

        return response()->json($this->present($memo), 201);
    }

    public function show(Request $request, Document $memo): JsonResponse
    {
        $this->ensureMemo($memo);
        abort_unless($this->canView($request->user(), $memo), 403, 'You do not have access to this memo.');

        return response()->json($this->present($memo));
    }

    public function update(Request $request, Document $memo): JsonResponse
    {
        $this->ensureMemo($memo);
        $this->ensureEditable($request->user(), $memo);

        $data = $this->validateMemo($request);
        $attachmentCount = $memo->attachments()->count() + count($request->file('attachments', []));
        if ($attachmentCount > 10) {
            throw ValidationException::withMessages([
                'attachments' => ['A memo can have at most 10 original attachments.'],
            ]);
        }
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $data, $memo, &$storedPaths): void {
                $attachmentCount = count($request->file('attachments', []));
                $auditRemarks = $this->describeMemoUpdate($memo, $data, $attachmentCount);

                $memo->update([
                    'category_id' => $data['category_id'],
                    'name' => $data['subject'],
                    'description' => $data['body'],
                    'modified_by' => $request->user()->id,
                ]);

                if (! $memo->workflow_id && ! empty($data['workflow_id'])) {
                    $workflow = DocumentWorkflow::active()->findOrFail($data['workflow_id']);
                    $this->workflowService->applyToDocument($memo, $workflow);
                }

                foreach ($request->file('attachments', []) as $file) {
                    $attachment = $this->attachmentService->store($memo, $file, $request->user());
                    $storedPaths[] = $attachment->file_path;
                }

                $this->recordAudit(
                    $memo,
                    $request->user(),
                    DocumentWorkflowAction::ACTION_MEMO_UPDATED,
                    $auditRemarks,
                );
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($storedPaths);
            throw $error;
        }

        return response()->json($this->present($memo->fresh()));
    }

    public function destroy(Request $request, Document $memo): JsonResponse
    {
        $this->ensureMemo($memo);
        $this->ensureEditable($request->user(), $memo);

        DB::transaction(function () use ($request, $memo): void {
            $this->recordAudit(
                $memo,
                $request->user(),
                DocumentWorkflowAction::ACTION_MEMO_DELETED,
                'Memo draft deleted.',
            );
            $memo->update(['deleted_by' => $request->user()->id]);
            $memo->delete();
        });

        return response()->json(['message' => 'Memo draft deleted.']);
    }

    public function destroyAttachment(
        Request $request,
        Document $memo,
        DocumentAttachment $attachment,
    ): JsonResponse {
        $this->ensureMemo($memo);
        $this->ensureEditable($request->user(), $memo);
        abort_unless($attachment->document_id === $memo->id, 404);
        abort_unless($attachment->transition_event_id === null, 422, 'Forwarded attachments cannot be removed.');

        $attachmentName = $attachment->original_name;
        $this->attachmentService->delete($attachment);
        $this->recordAudit(
            $memo,
            $request->user(),
            DocumentWorkflowAction::ACTION_MEMO_ATTACHMENT_REMOVED,
            "Removed original attachment: {$attachmentName}",
        );

        return response()->json(['message' => 'Attachment removed.']);
    }

    public function downloadAttachment(
        Request $request,
        Document $memo,
        DocumentAttachment $attachment,
    ) {
        $this->ensureMemo($memo);
        abort_unless($attachment->document_id === $memo->id, 404);
        abort_unless($this->canView($request->user(), $memo), 403, 'You do not have access to this attachment.');
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404, 'Attachment file not found.');

        $attachmentType = $attachment->transition_event_id ? 'forwarded' : 'original';
        $this->recordAudit(
            $memo,
            $request->user(),
            DocumentWorkflowAction::ACTION_MEMO_ATTACHMENT_DOWNLOADED,
            "Downloaded {$attachmentType} attachment: {$attachment->original_name}",
        );

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }

    private function validateMemo(Request $request): array
    {
        return $request->validate([
            'category_id' => [
                'required',
                Rule::exists('document_categories', 'id')->whereNull('deleted_at'),
            ],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'workflow_id' => [
                'nullable',
                Rule::exists('document_workflows', 'id')
                    ->where('is_active', true)
                    ->where('is_draft', false)
                    ->whereNull('deleted_at'),
            ],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:51200'],
        ]);
    }

    private function present(Document $memo): Document
    {
        return $memo->load([
            'category:id,name',
            'creator:id,name',
            'modifier:id,name',
            'workflow:id,name,description',
            'currentStep:id,name,slug,is_initial,is_final',
            'attachments.uploadedBy:id,name',
            'activeAssignments.assignee:id,name',
            'transitionEvents.actor:id,name',
            'transitionEvents.transition:id,name,slug',
            'transitionEvents.actions.toUser:id,name',
            'transitionEvents.attachments.uploadedBy:id,name',
        ]);
    }

    private function ensureMemo(Document $document): void
    {
        abort_unless($document->document_type === Document::TYPE_MEMO, 404);
    }

    private function ensureEditable(User $user, Document $memo): void
    {
        abort_unless(
            (int) $memo->created_by === (int) $user->id && ! $memo->transitionEvents()->exists(),
            403,
            'Only the creator can edit an unsent memo draft.'
        );
    }

    private function canView(User $user, Document $memo): bool
    {
        if ($user->hasAnyRole(['admin', 'super_admin'])
            || $user->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        try {
            if ($user->hasPermissionTo('view_all document', 'sanctum')) {
                return true;
            }
        } catch (\Throwable) {
        }

        return (int) $memo->created_by === (int) $user->id
            || $memo->workflowAssignments()->where('user_id', $user->id)->exists()
            || $memo->workflowActions()->where(function (Builder $query) use ($user) {
                $query->where('from_user_id', $user->id)
                    ->orWhere('to_user_id', $user->id);
            })->exists();
    }

    private function recordAudit(Document $memo, User $actor, string $action, ?string $remarks = null): void
    {
        $memo->workflowActions()->create([
            'action' => $action,
            'from_user_id' => $actor->id,
            'to_user_id' => null,
            'remarks' => $remarks,
            'acted_at' => now(),
        ]);
    }

    private function describeMemoUpdate(Document $memo, array $data, int $attachmentCount): string
    {
        $changes = [];

        if ((int) $memo->category_id !== (int) $data['category_id']) {
            $changes[] = 'category';
        }
        if ($memo->name !== $data['subject']) {
            $changes[] = 'subject';
        }
        if ($memo->description !== $data['body']) {
            $changes[] = 'body';
        }
        if (! $memo->workflow_id && ! empty($data['workflow_id'])) {
            $changes[] = 'workflow';
        }

        $remarks = $changes
            ? 'Updated '.implode(', ', $changes)
            : 'Memo draft saved without content changes';

        return $remarks.$this->attachmentCountSuffix($attachmentCount).'.';
    }

    private function attachmentCountSuffix(int $count): string
    {
        if ($count === 0) {
            return '';
        }

        return " with {$count} original ".($count === 1 ? 'attachment' : 'attachments');
    }
}
