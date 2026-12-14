<?php

namespace App\Services;

use App\Models\DMS\FileRequest;
use App\Models\DMS\FileRequestSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FileRequestService
{
    // -------------------------------------------------------------------------
    // CRUD
    // -------------------------------------------------------------------------
 
    public function create(User $actor, array $data): FileRequest
    {
        return FileRequest::create([
            'public_id'             => (string) Str::uuid(),
            'created_by'            => $actor->id,
            'subject'               => $data['subject'],
            'description'           => $data['description'] ?? null,
            'email'                 => $data['email'] ?? null,
            'max_file_size_kb'      => $data['max_file_size_kb'],
            'max_documents'         => $data['max_documents'],
            'allowed_extensions'    => $data['allowed_extensions'],
            'expires_at'            => $data['expires_at'] ?? null,
            'is_active'             => $data['is_active'] ?? true,
            'is_password_protected' => ! empty($data['password']),
            'password'              => ! empty($data['password'])
                                        ? bcrypt($data['password'])
                                        : null,
        ]);
    }
 
    public function update(FileRequest $fileRequest, array $data): FileRequest
    {
        $updates = [
            'subject'            => $data['subject']            ?? $fileRequest->subject,
            'description'        => $data['description']        ?? $fileRequest->description,
            'email'              => $data['email']              ?? $fileRequest->email,
            'max_file_size_kb'   => $data['max_file_size_kb']   ?? $fileRequest->max_file_size_kb,
            'max_documents'      => $data['max_documents']      ?? $fileRequest->max_documents,
            'allowed_extensions' => $data['allowed_extensions'] ?? $fileRequest->allowed_extensions,
            'expires_at'         => array_key_exists('expires_at', $data)
                                    ? $data['expires_at']
                                    : $fileRequest->expires_at,
            'is_active'          => $data['is_active']          ?? $fileRequest->is_active,
        ];

        if (array_key_exists('password', $data)) {
            if (! empty($data['password'])) {
                $updates['is_password_protected'] = true;
                $updates['password']              = bcrypt($data['password']);
            } else {
                // Empty string = remove password protection
                $updates['is_password_protected'] = false;
                $updates['password']              = null;
            }
        }

        $fileRequest->update($updates);
 
        return $fileRequest->fresh();
    }
 
    public function delete(FileRequest $fileRequest): void
    {
        $fileRequest->delete();
    }
 
    // -------------------------------------------------------------------------
    // Public upload flow
    // -------------------------------------------------------------------------
 
    /**
     * Resolve a public_id to a valid FileRequest, enforcing all guards.
     */
    public function resolve(string $publicId): FileRequest
    {
        $fileRequest = FileRequest::with('creator:id,name')
            ->where('public_id', $publicId)
            ->firstOrFail();
 
        if (! $fileRequest->is_active) {
            throw ValidationException::withMessages([
                'link' => ['This file request is no longer active.'],
            ]);
        }
 
        if ($fileRequest->is_expired) {
            throw ValidationException::withMessages([
                'link' => ['This file request link has expired.'],
            ]);
        }
 
        return $fileRequest;
    }
 
    /**
     * Upload a file against a file request (public, no auth required).
     */
    public function upload(FileRequest $fileRequest, UploadedFile $file, array $data): FileRequestSubmission
    {
        return DB::transaction(function () use ($fileRequest, $file, $data) {
 
            // Re-check submission count inside transaction to prevent race conditions
            $currentCount = $fileRequest->submissions()->count();
 
            if ($currentCount >= $fileRequest->max_documents) {
                throw ValidationException::withMessages([
                    'file' => ['The maximum number of uploads for this request has been reached.'],
                ]);
            }
 
            // Validate extension
            $ext = strtolower($file->getClientOriginalExtension());
            $allowed = array_map('strtolower', $fileRequest->allowed_extensions);
 
            if (! in_array($ext, $allowed, true)) {
                throw ValidationException::withMessages([
                    'file' => ["File type .{$ext} is not allowed. Allowed types: " . implode(', ', $allowed)],
                ]);
            }
 
            // Validate size
            $fileSizeKb = (int) ceil($file->getSize() / 1024);
            if ($fileSizeKb > $fileRequest->max_file_size_kb) {
                $maxMb = round($fileRequest->max_file_size_kb / 1024, 1);
                throw ValidationException::withMessages([
                    'file' => ["File exceeds the maximum allowed size of {$maxMb} MB."],
                ]);
            }
 
            // Store file
            $folder   = "file-requests/{$fileRequest->public_id}";
            $filePath = $file->store($folder, 'public');
 
            return FileRequestSubmission::create([
                'file_request_id' => $fileRequest->id,
                'uploader_name'   => $data['uploader_name'] ?? null,
                'uploader_email'  => $data['uploader_email'] ?? null,
                'original_name'   => $file->getClientOriginalName(),
                'file_path'       => $filePath,
                'mime_type'       => $file->getMimeType(),
                'file_size'       => $file->getSize(),
                'status'          => FileRequestSubmission::STATUS_PENDING,
            ]);
        });
    }
 
    // -------------------------------------------------------------------------
    // Review
    // -------------------------------------------------------------------------
 
    public function approve(FileRequestSubmission $submission, User $reviewer, ?string $remarks = null): FileRequestSubmission
    {
        $this->assertReviewable($submission);
 
        $submission->update([
            'status'           => FileRequestSubmission::STATUS_APPROVED,
            'reviewer_remarks' => $remarks,
            'reviewed_by'      => $reviewer->id,
            'reviewed_at'      => now(),
        ]);
 
        return $submission->fresh('reviewedBy');
    }
 
    public function reject(FileRequestSubmission $submission, User $reviewer, ?string $remarks = null): FileRequestSubmission
    {
        $this->assertReviewable($submission);
 
        $submission->update([
            'status'           => FileRequestSubmission::STATUS_REJECTED,
            'reviewer_remarks' => $remarks,
            'reviewed_by'      => $reviewer->id,
            'reviewed_at'      => now(),
        ]);
 
        return $submission->fresh('reviewedBy');
    }

    public function verifyPassword(FileRequest $fileRequest, string $password): bool
    {
        if (! $fileRequest->is_password_protected) {
            return true;
        }

        return Hash::check($password, $fileRequest->password);
    }
 
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------
 
    private function assertReviewable(FileRequestSubmission $submission): void
    {
        if ($submission->status !== FileRequestSubmission::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'submission' => ['This submission has already been reviewed.'],
            ]);
        }
    }
 
    public function present(FileRequest $fileRequest): FileRequest
    {
        $fileRequest->submission_count = $fileRequest->submissions()->count();
        $fileRequest->pending_count    = $fileRequest->submissions()
            ->where('status', FileRequestSubmission::STATUS_PENDING)
            ->count();
        $fileRequest->public_url       = url("/file-request/{$fileRequest->public_id}");
 
        return $fileRequest;
    }
 
    public function presentSubmission(FileRequestSubmission $submission): FileRequestSubmission
    {
        $submission->file_url = Storage::disk('public')->url($submission->file_path);
 
        return $submission;
    }
}
