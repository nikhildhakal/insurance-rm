<?php

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DMS\FileRequest;
use App\Models\DMS\FileRequestSubmission;
use App\Models\Role;
use App\Services\FileRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FileRequestController extends Controller
{
    public function __construct(
        protected FileRequestService $service,
    ) {}
 
    // -------------------------------------------------------------------------
    // File Request CRUD
    // -------------------------------------------------------------------------
 
    public function index(Request $request): JsonResponse
    {
        $scope = $request->query('scope');

        $canViewAll = $this->canViewAllFileRequests($request);
        $canViewOwn = $this->canViewOwnFileRequests($request);

        abort_unless($canViewAll || $canViewOwn, 403, 'You do not have permission to view file requests.');

        // Force "my" scope for users who can only view their own
        if (!$canViewAll && $canViewOwn) {
            $scope = 'my';
        }

        $requests = FileRequest::query()
            ->with('creator:id,name')
            ->when($scope === 'my', fn ($q) => $q->where('created_by', $request->user()->id))
            ->latest()
            ->get()
            ->map(fn (FileRequest $req) => $this->service->present($req));

        return response()->json($requests);
    }

    private function canViewAllFileRequests(Request $request): bool
    {
        $user = $request->user();

        if (!$user) return false;

        if ($this->isAdmin($request)) return true;

        if (method_exists($user, 'hasPermissionTo')) {
            try {
                return $user->hasPermissionTo('view_all file request', 'sanctum');
            } catch (\Throwable) {}
        }

        $roleNames = Role::query()
            ->where('guard_name', 'sanctum')
            ->whereHas('permissions', function ($query) {
                $query->where('name', 'view_all file_request')
                    ->where('guard_name', 'sanctum');
            })
            ->pluck('name')
            ->all();

        return $user->hasAnyRole($roleNames);
    }

    private function canViewOwnFileRequests(Request $request): bool
    {
        $user = $request->user();

        if (!$user) return false;

        if (method_exists($user, 'hasPermissionTo')) {
            try {
                return $user->hasPermissionTo('view file request', 'sanctum');
            } catch (\Throwable) {}
        }

        $roleNames = Role::query()
            ->where('guard_name', 'sanctum')
            ->whereHas('permissions', function ($query) {
                $query->where('name', 'view file request')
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
 
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject'            => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:5000'],
            'email'              => ['nullable', 'email', 'max:255'],
            'max_file_size_kb'   => ['required', 'integer', 'min:1', 'max:102400'], // max 100MB
            'max_documents'      => ['required', 'integer', 'min:1', 'max:100'],
            'allowed_extensions' => ['required', 'array', 'min:1'],
            'allowed_extensions.*' => ['string', 'max:10'],
            'expires_at'         => ['nullable', 'date', 'after:now'],
            'is_active'          => ['nullable', 'boolean'],
            'password'           => ['nullable', 'string', 'min:4', 'max:100'],
        ]);
 
        $fileRequest = $this->service->create($request->user(), $data);
 
        return response()->json(
            $this->service->present($fileRequest->load('creator:id,name')),
            201
        );
    }
 
    public function show(FileRequest $fileRequest): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($fileRequest);
 
        $fileRequest->load([
            'creator:id,name',
            'submissions.reviewedBy:id,name',
        ]);
 
        $fileRequest = $this->service->present($fileRequest);
 
        return response()->json($fileRequest);
    }
 
    public function update(Request $request, FileRequest $fileRequest): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($fileRequest);
 
        $data = $request->validate([
            'subject'            => ['sometimes', 'required', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:5000'],
            'email'              => ['nullable', 'email', 'max:255'],
            'max_file_size_kb'   => ['sometimes', 'required', 'integer', 'min:1', 'max:102400'],
            'max_documents'      => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'allowed_extensions' => ['sometimes', 'required', 'array', 'min:1'],
            'allowed_extensions.*' => ['string', 'max:10'],
            'expires_at'         => ['nullable', 'date'],
            'is_active'          => ['nullable', 'boolean'],
            'password'           => ['nullable', 'string', 'min:4', 'max:100'],
        ]);
 
        $fileRequest = $this->service->update($fileRequest, $data);
 
        return response()->json(
            $this->service->present($fileRequest->load('creator:id,name'))
        );
    }
 
    public function destroy(FileRequest $fileRequest): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($fileRequest);
 
        $this->service->delete($fileRequest);
 
        return response()->json(null, 204);
    }

    // -------------------------------------------------------------------------
    // Public Functions
    // -------------------------------------------------------------------------
    /**
     * Show the file request details for the public upload form.
     * No auth required.
     */
    public function showPublicForm(string $publicId): JsonResponse
    {
        $fileRequest = $this->service->resolve($publicId);
 
        if ($fileRequest->is_password_protected) {
            return response()->json([
                'is_password_protected' => true,
                'subject'               => $fileRequest->subject,
                'requested_by'          => $fileRequest->creator?->name,
            ]);
        }

        return $this->fullDetails($fileRequest);
    }
 
    /**
     * Handle a public file upload against a file request.
     * No auth required.
     */
    public function uploadPublic(Request $request, string $publicId): JsonResponse
    {
        $fileRequest = $this->service->resolve($publicId);
 
        if ($fileRequest->is_password_protected) {
            $data = $request->validate([
                'password' => ['required', 'string'],
            ]);

            if (! $this->service->verifyPassword($fileRequest, $data['password'])) {
                throw ValidationException::withMessages([
                    'password' => ['Incorrect password.'],
                ]);
            }
        }

        $data = $request->validate([
            'file'           => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', "max:{$fileRequest->max_file_size_kb}"],
            'uploader_name'  => ['nullable', 'string', 'max:255'],
            'uploader_email' => ['nullable', 'email', 'max:255'],
        ]);

        $submission = $this->service->upload(
            $fileRequest,
            $request->file('file'),
            $data
        );

        return response()->json([
            'message'         => 'File uploaded successfully.',
            'original_name'   => $submission->original_name,
            'slots_remaining' => max(0, $fileRequest->max_documents - $fileRequest->submissions()->count()),
        ], 201);
    }

    public function unlock(Request $request, string $publicId): JsonResponse
    {
        $fileRequest = $this->service->resolve($publicId);

        abort_unless($fileRequest->is_password_protected, 422, 'This request is not password protected.');

        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! $this->service->verifyPassword($fileRequest, $data['password'])) {
            throw ValidationException::withMessages([
                'password' => ['Incorrect password.'],
            ]);
        }

        return $this->fullDetails($fileRequest);
    }
 
    // -------------------------------------------------------------------------
    // Submissions
    // -------------------------------------------------------------------------
 
    public function submissions(FileRequest $fileRequest): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($fileRequest);
 
        $submissions = $fileRequest->submissions()
            ->with('reviewedBy:id,name')
            ->latest()
            ->get();
 
        return response()->json($submissions);
    }
 
    public function approve(Request $request, FileRequest $fileRequest, FileRequestSubmission $submission): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($fileRequest);
 
        abort_if($submission->file_request_id !== $fileRequest->id, 404);
 
        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);
 
        $submission = $this->service->approve($submission, $request->user(), $data['remarks'] ?? null);
 
        return response()->json($this->service->presentSubmission($submission));
    }
 
    public function reject(Request $request, FileRequest $fileRequest, FileRequestSubmission $submission): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($fileRequest);
 
        abort_if($submission->file_request_id !== $fileRequest->id, 404);
 
        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);
 
        $submission = $this->service->reject($submission, $request->user(), $data['remarks'] ?? null);
 
        return response()->json($this->service->presentSubmission($submission));
    }
 
    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------
    private function fullDetails(FileRequest $fileRequest): JsonResponse
    {
        $submissionCount = $fileRequest->submissions()->count();

        return response()->json([
            'subject'               => $fileRequest->subject,
            'description'           => $fileRequest->description,
            'max_file_size_kb'      => $fileRequest->max_file_size_kb,
            'max_documents'         => $fileRequest->max_documents,
            'allowed_extensions'    => $fileRequest->allowed_extensions,
            'expires_at'            => $fileRequest->expires_at,
            'slots_remaining'       => max(0, $fileRequest->max_documents - $submissionCount),
            'requested_by'          => $fileRequest->creator?->name,
            'is_password_protected' => false, // already unlocked at this point
        ]);
    }

    private function authorizeOwnerOrAdmin(FileRequest $fileRequest): void
    {
        $user = request()->user();
 
        abort_unless(
            $fileRequest->created_by === $user->id ||
            $user->hasAnyRole(['admin', 'super_admin']),
            403,
            'You do not have permission to manage this file request.'
        );
    }
}
