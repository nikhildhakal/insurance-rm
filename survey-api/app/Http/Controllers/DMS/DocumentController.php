<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Jobs\DMS\PermanentlyDeleteDocumentJob;
use App\Models\DMS\DocumentVersion;
use App\Models\DMS\DocumentWorkflow;
use App\Models\Role;
use App\Models\DMS\Document;
use App\Models\DMS\DocumentWorkflowAction;
use App\Models\User;
use App\Services\DocumentShareLinkService;
use App\Services\DocumentVersionService;
use App\Services\DocumentWorkflowService;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentWorkflowService $documentWorkflowService,
        protected DocumentShareLinkService $shareService,
        protected DocumentVersionService $versionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $scope    = $request->query('scope');
        $archived = $request->boolean('archived', false);
        $trashed  = $request->boolean('trashed', false);

        $canViewAll = $this->canViewAllDocuments($request);
        $canViewOwn = $this->canViewOwnDocuments($request);

        // Must have at least one permission
        abort_unless($canViewAll || $canViewOwn, 403, 'You do not have permission to view documents.');

        // Users with only "view document" are restricted to their own documents
        if (!$canViewAll && $canViewOwn) {
            $scope = 'my';
        }

        if ($archived && $trashed) {
            abort(400, 'Cannot filter by both archived and trashed documents.');
        }

        $documents = Document::query()
            ->when($trashed, fn($q) => $q->onlyTrashed())
            ->when($archived, fn($q) => $q->archived(), fn($q) => $q->active())
            ->with([
                'category',
                'creator',
                'modifier',
                'approvedBy',
                'workflow',
                'currentStep',
                'workflowActions.fromUser',
                'workflowActions.toUser',
                'signedBy',
                ...$archived ? ['archivedBy', 'unarchivedBy'] : [],
                ...$trashed  ? ['deleter'] : [],
            ])
            ->withCount('allAttachments')
            ->when($scope === 'my' && !$archived, function ($query) use ($request) {
                $userId = $request->user()?->id;

                $query->where(function ($q) use ($userId) {
                    $q->where('created_by', $userId)
                        ->orWhereHas('activeAssignments', function ($q) use ($userId) {
                            $q->where('user_id', $userId);
                        });
                });
            })
            ->latest()
            ->get()
            ->map(fn(Document $document) => $this->present($document));

        return response()->json($documents);
    }

    public function show(Request $request, Document $document): JsonResponse
    {
        if ($document->document_type === Document::TYPE_MEMO) {
            abort_unless($this->canViewMemo($request, $document), 403, 'You do not have access to this memo.');
        }

        return response()->json($this->present($document->load([
            'category',
            'creator',
            'modifier',
            'deleter',
            'approvedBy',
            'workflowActions.fromUser',
            'workflowActions.toUser',
            'signedBy'
        ])));
    }

    public function showLink(string $token)
    {
        $link = $this->shareService->resolve($token);

        $fileUrl = Storage::temporaryUrl(
            $link->document->file_path,
            now()->addMinutes(5)
        );

        return redirect()->away($fileUrl);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => [
                'required',
                Rule::exists('document_categories', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'file' => ['required', 'file', 'max:51200'],
            'expires_at' => ['nullable', 'date']
        ]);

        $file = $request->file('file');
        $path = $this->storeFile($file, $data['name']);
        $userId = $request->user()?->id;

        $document = Document::create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'expires_at' => $data['expires_at'] ?? null,
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'created_by' => $userId,
            'modified_by' => $userId,
        ]);

        // Create v1.0
        $version = DocumentVersion::create([
            'document_id'    => $document->id,
            'uploaded_by'    => $userId,
            'major'          => 1,
            'minor'          => 0,
            'file_path'      => $path,
            'mime_type'      => $file->getMimeType(),
            'file_size'      => $file->getSize(),
            'change_summary' => 'Initial upload',
            'is_current'     => true,
        ]);

        $document->update(['current_version_id' => $version->id]);

        return response()->json(
            $this->present($document->fresh($this->documentRelations())),
            201
        );
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        abort_if($document->document_type === Document::TYPE_MEMO, 422, 'Use the memo draft endpoint to edit memos.');
        abort_unless($this->canEditDocument($request, $document), 403, 'Approved documents can only be edited by the approver, admin, or super admin.');

        $data = $request->validate([
            'category_id' => [
                'required',
                Rule::exists('document_categories', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'max:51200'],
            'expires_at' => ['nullable', 'date']
        ]);

        $document->fill([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'modified_by' => $request->user()?->id,
            'expires_at' => $data['expires_at'] ?? $document->expires_at,
        ]);

        $file = $request->file('file');
        if ($file instanceof UploadedFile) {
            // Delegate to version service — creates a minor bump version
            $this->versionService->upload($document, $request->user(), [
                'file'           => $file,
                'bump'           => 'minor',
                'change_summary' => 'Updated via edit form',
            ]);
        } else {
            $document->save();
        }

        return response()->json($this->present($document->fresh($this->documentRelations())));
    }

    public function destroy(Request $request, Document $document): JsonResponse
    {
        abort_if($document->document_type === Document::TYPE_MEMO, 422, 'Only memo drafts can be deleted from the memo module.');
        abort_unless(
            $document->workflow_status !== Document::STATUS_APPROVED || $this->isAdmin($request),
            403,
            'Approved documents can only be deleted by admin or super admin.'
        );

        DB::transaction(function () use ($request, $document) {
            $document->deleted_by = $request->user()?->id;
            $document->save();

            DocumentWorkflowAction::create([
                'document_id'  => $document->id,
                'action'       => 'deleted',
                'from_user_id' => $request->user()?->id,
                'to_user_id'   => null,
                'remarks'      => 'Document soft deleted',
                'acted_at'     => now(),
            ]);

            // Versions are not hard-deleted — they stay for audit trail
            // Queue a job instead of deleting inline during permanent delete
            $document->delete(); // soft delete
        });

        return response()->json([
            'message' => 'Document deleted successfully.',
        ]);
    }

    public function forceDestroy(Request $request, string $key): JsonResponse
    {
        $document = Document::withTrashed()->where('public_id', $key)
            ->orWhere('id', $key)
            ->firstOrFail();

        abort_unless(
            $this->isAdmin($request),
            403,
            'Only admins can permanently delete documents.'
        );

        PermanentlyDeleteDocumentJob::dispatch(
            $document->id,
            $document->versions()->pluck('file_path')->toArray(), // also scope versions
            $document->file_path,
            $document->allAttachments()->pluck('file_path')->toArray(),
        );

        DocumentWorkflowAction::create([
            'document_id'  => $document->id,
            'action'       => 'force_deleted',
            'from_user_id' => $request->user()?->id,
            'to_user_id'   => null,
            'remarks'      => 'Document permanently deleted',
            'acted_at'     => now(),
        ]);

        $document->forceDelete();

        return response()->json([
            'message' => 'Document permanently deleted.',
        ]);
    }

    public function archive(Request $request, string $key): JsonResponse
    {
        $document = Document::where('public_id', $key)
            ->orWhere('id', $key)
            ->firstOrFail();

        abort_if($document->document_type === Document::TYPE_MEMO, 422, 'Memo archiving is not available in this release.');

        $request->validate([
            'reason'        => ['nullable', 'string', 'max:1000'],
        ]);

        $document->update([
            'is_archived' => true,
            'archived_by' => auth()->id(),
            'archived_at' => now(),
            'archive_reason' => $request->reason
        ]);

        $document->workflowActions()->create([
            'action'       => 'archived',
            'from_user_id' => auth()->id(),
            'remarks'      => $request->reason,
            'acted_at'     => now(),
        ]);

        return response()->json([
            'message'  => 'Document archived successfully.',
            'document' => $document->fresh()->load([
                'category',
                'creator',
                'modifier',
                'currentStep',
                'workflowActions.fromUser',
                'workflowActions.toUser',
                'workflow',
                'signedBy',
            ]),
        ]);
    }

    public function unarchive(Request $request, string $key): JsonResponse
    {
        $document = Document::where('public_id', $key)
            ->orWhere('id', $key)
            ->firstOrFail();

        $request->validate([
            'reason'        => ['nullable', 'string', 'max:1000'],
        ]);

        $document->update([
            'is_archived' => false,
            'unarchived_by' => auth()->id(),
            'unarchived_at' => now(),
        ]);

        $document->workflowActions()->create([
            'action'       => 'restored',
            'from_user_id' => auth()->id(),
            'remarks'      => 'Restored archived',
            'acted_at'     => now(),
        ]);

        return response()->json([
            'message'  => 'Document un-archived successfully.',
            'document' => $document->fresh()->load([
                'category',
                'creator',
                'modifier',
                'currentStep',
                'workflowActions.fromUser',
                'workflowActions.toUser',
                'workflow',
                'signedBy',
            ]),
        ]);
    }

    /**
     * Restore a soft-deleted document.
     * 
     * @param Request $request
     * @param Document $document
     * @return JsonResponse
     */
    public function restore(Request $request, Document $document): JsonResponse
    {
        abort_unless(
            $this->isAdmin($request),
            403,
            'Only admins can restore deleted documents.'
        );

        abort_unless(
            $document->trashed(),
            422,
            'This document has not been deleted.'
        );

        DB::transaction(function () use ($request, $document) {
            $document->deleted_by = null;
            $document->save();

            $document->restore();

            DocumentWorkflowAction::create([
                'document_id'  => $document->id,
                'action'       => 'restored',
                'from_user_id' => $request->user()?->id,
                'to_user_id'   => null,
                'remarks'      => 'Document restored from trash',
                'acted_at'     => now(),
            ]);
        });

        return response()->json(
            $this->present($document->fresh($this->documentRelations()))
        );
    }

    public function forward(Request $request, Document $document): JsonResponse
    {
        return $this->routeDocument(
            $request,
            $document,
            DocumentWorkflowAction::ACTION_FORWARD,
            Document::STATUS_FORWARDED,
            'Document forwarded successfully.'
        );
    }

    public function recommend(Request $request, Document $document): JsonResponse
    {
        return $this->routeDocument(
            $request,
            $document,
            DocumentWorkflowAction::ACTION_RECOMMEND,
            Document::STATUS_RECOMMENDED,
            'Document recommended successfully.'
        );
    }

    public function approve(Request $request, Document $document): JsonResponse
    {
        $this->ensureDocumentIsNotApproved($document);
        $this->ensureActionMatchesWorkflowStatus($document, DocumentWorkflowAction::ACTION_APPROVE);

        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $document = DB::transaction(function () use ($request, $document, $data): Document {
            $userId = $request->user()?->id;

            $document->workflowActions()->create([
                'action' => DocumentWorkflowAction::ACTION_APPROVE,
                'from_user_id' => $userId,
                'remarks' => $data['remarks'] ?? null,
                'acted_at' => now(),
            ]);

            $document->update([
                'workflow_status' => Document::STATUS_APPROVED,
                'approved_by' => $userId,
                'approved_at' => now(),
                'approval_remarks' => $data['remarks'] ?? null,
                'modified_by' => $userId,
            ]);

            return $document->fresh($this->documentRelations());
        });

        return response()->json([
            'message' => 'Document approved successfully.',
            'document' => $this->present($document),
        ]);
    }

    public function assignableUsers(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', Rule::in([
                DocumentWorkflowAction::ACTION_FORWARD,
                DocumentWorkflowAction::ACTION_RECOMMEND,
            ])],
        ]);

        $permission = $this->permissionForAction($data['action']);

        $users = $this->usersWithPermissionQuery($permission)
            ->whereKeyNot($request->user()?->id)
            ->select('id', 'name')->with('roles:id,name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function myTasks(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $documents = Document::query()
            ->active()
            ->with([
                ...$this->documentRelations(),
                'activeAssignments.assignee',
            ])
            ->whereHas('activeAssignments', fn($q) => $q->where('user_id', $userId))
            ->latest()
            ->get()
            ->map(fn(Document $document) => $this->present($document));

        return response()->json($documents);
    }

    public function audit_trails(Request $request): JsonResponse
    {
        $userId  = $request->user()->id;
        $isAdmin = $this->isAdmin($request);

        $rows = DocumentWorkflowAction::whereHas('document')
            ->with([
                'document:id,public_id,document_type,name,mime_type,category_id,deleted_at',
                'document.category:id,name',
                'fromUser:id,name',
                'toUser:id,name',
                'transition:id,name,slug',
            ])
            ->when(! $isAdmin, function ($query) use ($userId) {
                // Show only actions on documents the user created,
                // was involved in as an actor, or was a recipient of
                $query->where(function ($q) use ($userId) {
                    $q->where('from_user_id', $userId)
                        ->orWhere('to_user_id', $userId)
                        ->orWhereHas('document', fn($q) => $q->where('created_by', $userId));
                });
            })
            ->latest('acted_at')
            ->paginate(10);

        return response()->json($rows);
    }

    private function present(Document $document): Document
    {
        $document->file_url = $document->file_path
            ? FileUploadService::getDocumentUrl($document->file_path)
            : null;
        $document->file_size_human = $this->formatBytes((int) $document->file_size);

        return $document;
    }

    private function routeDocument(Request $request, Document $document, string $action, string $status, string $message): JsonResponse
    {
        $this->ensureDocumentIsNotApproved($document);
        $this->ensureActionMatchesWorkflowStatus($document, $action);

        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->ensureUsersCanReceiveAction($data['user_ids'], $action);

        $document = DB::transaction(function () use ($request, $document, $data, $action, $status): Document {
            $userId = $request->user()?->id;

            foreach ($data['user_ids'] as $targetUserId) {
                $document->workflowActions()->create([
                    'action' => $action,
                    'from_user_id' => $userId,
                    'to_user_id' => $targetUserId,
                    'remarks' => $data['remarks'] ?? null,
                    'acted_at' => now(),
                ]);
            }

            $document->update([
                'workflow_status' => $this->nextWorkflowStatus($document, $status),
                'modified_by' => $userId,
            ]);

            return $document->fresh($this->documentRelations());
        });

        return response()->json([
            'message' => $message,
            'document' => $this->present($document),
        ]);
    }

    /**
     * @param array<int, int|string> $userIds
     */
    private function ensureUsersCanReceiveAction(array $userIds, string $action): void
    {
        $permission = $this->permissionForAction($action);
        $allowedUserIds = $this->usersWithPermissionQuery($permission)
            ->whereIn('id', $userIds)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        $missingUserIds = collect($userIds)
            ->map(fn($id) => (int) $id)
            ->diff($allowedUserIds)
            ->values()
            ->all();

        abort_if(
            !empty($missingUserIds),
            422,
            "Selected users must have the '{$permission}' permission."
        );
    }

    private function permissionForAction(string $action): string
    {
        return match ($action) {
            DocumentWorkflowAction::ACTION_RECOMMEND => 'approve document',
            DocumentWorkflowAction::ACTION_FORWARD => 'recommend document',
            default => 'forward document',
        };
    }

    private function usersWithPermissionQuery(string $permission)
    {
        $roleNames = Role::query()
            ->where('guard_name', 'sanctum')
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('name', $permission)
                    ->where('guard_name', 'sanctum');
            })
            ->pluck('name');

        return User::query()
            ->where(function ($query) use ($permission, $roleNames) {
                $query->whereHas('roles.permissions', function ($permissionQuery) use ($permission) {
                    $permissionQuery->where('name', $permission)
                        ->where('guard_name', 'sanctum');
                });

                if ($roleNames->isNotEmpty()) {
                    $query->orWhereHas('roles', fn($q) => $q->whereIn('name', $roleNames));
                }
            });
    }

    private function ensureDocumentIsNotApproved(Document $document): void
    {
        abort_if(
            $document->workflow_status === Document::STATUS_APPROVED,
            403,
            'Approved documents cannot be forwarded, recommended, or approved again.'
        );
    }

    private function ensureActionMatchesWorkflowStatus(Document $document, string $action): void
    {
        $currentStatus = $document->workflow_status ?: Document::STATUS_PENDING;
        $expectedStatus = match ($action) {
            DocumentWorkflowAction::ACTION_RECOMMEND => Document::STATUS_FORWARDED,
            DocumentWorkflowAction::ACTION_APPROVE => Document::STATUS_RECOMMENDED,
            default => Document::STATUS_PENDING,
        };
        $expectedStatuses = $expectedStatus === Document::STATUS_PENDING
            ? [Document::STATUS_PENDING, 'pending']
            : [$expectedStatus];

        abort_unless(
            in_array($currentStatus, $expectedStatuses, true),
            403,
            'Document must be ' . ($expectedStatus === Document::STATUS_PENDING ? 'pending' : $expectedStatus) . ' before this action.'
        );
    }

    private function nextWorkflowStatus(Document $document, string $status): string
    {
        return $status;
    }

    /**
     * @return array<int, string>
     */
    private function documentRelations(): array
    {
        return [
            'category',
            'creator',
            'modifier',
            'deleter',
            'approvedBy',
            'workflow',
            'currentStep',
            'currentVersionRecord',  // add this
            'workflowActions.fromUser',
            'workflowActions.toUser',
            'signedBy'
        ];
    }

    private function canEditDocument(Request $request, Document $document): bool
    {
        if ($document->workflow_status !== Document::STATUS_APPROVED) {
            return true;
        }

        $userId = $request->user()?->id;

        return $this->isAdmin($request) || ($userId !== null && (int) $document->approved_by === (int) $userId);
    }

    private function canViewMemo(Request $request, Document $document): bool
    {
        if ($this->isAdmin($request) || $this->canViewAllDocuments($request)) {
            return true;
        }

        $userId = $request->user()?->id;
        if (! $userId) {
            return false;
        }

        return (int) $document->created_by === (int) $userId
            || $document->workflowAssignments()->where('user_id', $userId)->exists()
            || $document->workflowActions()->where(function ($query) use ($userId) {
                $query->where('from_user_id', $userId)
                    ->orWhere('to_user_id', $userId);
            })->exists();
    }

    private function canViewAllDocuments(Request $request): bool
    {
        $user = $request->user();

        if (!$user) return false;

        if ($this->isAdmin($request)) return true;

        if (method_exists($user, 'hasPermissionTo')) {
            try {
                return $user->hasPermissionTo('view_all document', 'sanctum');
            } catch (\Throwable) {
            }
        }

        $roleNames = Role::query()
            ->where('guard_name', 'sanctum')
            ->whereHas('permissions', function ($query) {
                $query->where('name', 'view_all document')
                    ->where('guard_name', 'sanctum');
            })
            ->pluck('name')
            ->all();

        return $user->hasAnyRole($roleNames);
    }

    private function canViewOwnDocuments(Request $request): bool
    {
        $user = $request->user();

        if (!$user) return false;

        if (method_exists($user, 'hasPermissionTo')) {
            try {
                return $user->hasPermissionTo('view document', 'sanctum');
            } catch (\Throwable) {
            }
        }

        $roleNames = Role::query()
            ->where('guard_name', 'sanctum')
            ->whereHas('permissions', function ($query) {
                $query->where('name', 'view document')
                    ->where('guard_name', 'sanctum');
            })
            ->pluck('name')
            ->all();

        return $user->hasAnyRole($roleNames);
    }

    private function isAdmin(Request $request): bool
    {
        $user = $request->user();

        return (bool) $user?->hasAnyRole(['super_admin', 'admin']);
    }

    private function storeFile(UploadedFile $file, string $name): string
    {
        $folder = 'dms/documents';
        $disk = Storage::disk('public');

        if (!$disk->exists($folder)) {
            $disk->makeDirectory($folder);
        }

        $baseName = Str::slug($name) ?: 'document';
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $timestamp = now()->format('Ymd_His');
        $random = Str::lower(Str::random(8));
        $filename = "{$baseName}_{$timestamp}_{$random}.{$extension}";

        return $file->storeAs($folder, $filename, 'public');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = max(0, min($power, count($units) - 1));

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 1) . ' ' . $units[$power];
    }
}
