<?php

namespace App\Http\Controllers;

use App\Models\SurveyorDocument;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveyorDocumentController extends Controller
{
    private function payload(User $user): array
    {
        $documents = $user->surveyorDocuments()
            ->latest()
            ->get()
            ->map(function (SurveyorDocument $document) {
                $document->file_url = FileUploadService::getDocumentUrl($document->file_path);
                $document->is_image = FileUploadService::isImageFile($document->file_path);
                return $document;
            });

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'company_name' => $user->company_name,
                'role' => $user->role,
            ],
            'documents' => $documents,
            'license_documents' => $documents->where('document_type', 'surveyor_license')->values(),
            'company_registration_documents' => $documents->where('document_type', 'company_registration')->values(),
            'logo_document' => $user->logo ? (object) [
                'original_name' => basename($user->logo),
                'file_path' => $user->logo,
                'file_url' => FileUploadService::getDocumentUrl($user->logo),
                'is_image' => FileUploadService::isImageFile($user->logo),
            ] : null,
            'letterhead_top_document' => $documents->where('document_type', 'letterhead_top')->first() ?? null,
            'letterhead_bottom_document' => $documents->where('document_type', 'letterhead_bottom')->first() ?? null,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('surveyor'), 403);
        return response()->json($this->payload($request->user()));
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless($user->hasRole('surveyor'), 404);
        $me = $request->user();
        abort_unless($me->hasRole('super_admin') || $me->hasRole('admin') || $me->id === $user->id, 403);
        return response()->json($this->payload($user->loadMissing('surveyorDocuments')));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'license_files' => 'nullable|array',
            'license_files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp,doc,docx',
            'company_registration_files' => 'nullable|array',
            'company_registration_files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp,doc,docx',
            'logo_file' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,svg',
            'letterhead_top_file' => 'nullable|file|max:1024|mimes:pdf,jpg,jpeg,png,webp',
            'letterhead_bottom_file' => 'nullable|file|max:1024|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        $licenseFiles = $request->file('license_files', []);
        $companyFiles = $request->file('company_registration_files', []);
        $logoFile = $request->file('logo_file');
        $letterheadTop = $request->file('letterhead_top_file');
        $letterheadBottom = $request->file('letterhead_bottom_file');

        if (($data['company_name'] ?? null) === null && !$licenseFiles && !$companyFiles && !$logoFile && !$letterheadTop && !$letterheadBottom) {
            return response()->json(['message' => 'Upload at least one file or company name.'], 422);
        }

        DB::transaction(function () use ($request, $user, $data, $licenseFiles, $companyFiles) {
            if (array_key_exists('company_name', $data)) {
                $user->company_name = $data['company_name'];
                $user->save();
            }

            foreach ($licenseFiles as $file) {
                $this->saveDocument($user, $file, 'surveyor_license');
            }

            foreach ($companyFiles as $file) {
                $this->saveDocument($user, $file, 'company_registration');
            }
        });

        // Handle branding files outside the previous transaction to keep DB operations explicit
        if ($logoFile) {
            $path = FileUploadService::uploadDocumentAs($logoFile, $user->id, 'logo', 'logo');
            if ($path) {
                $user->logo = $path;
                $user->save();
            }
        }

        if ($letterheadTop) {
            DB::transaction(function () use ($user, $letterheadTop) {
                $this->saveDocument($user, $letterheadTop, 'letterhead_top');
            });
        }

        if ($letterheadBottom) {
            DB::transaction(function () use ($user, $letterheadBottom) {
                $this->saveDocument($user, $letterheadBottom, 'letterhead_bottom');
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Surveyor documents saved successfully',
            'data' => $this->payload($user->fresh()),
        ]);
    }

    private function saveDocument(User $user, $file, string $type): void
    {
        $path = FileUploadService::uploadDocument($file, $user->id, $type);

        SurveyorDocument::create([
            'user_id' => $user->id,
            'document_type' => $type,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }
}
