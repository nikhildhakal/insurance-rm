<?php

namespace App\Http\Controllers;

use App\Jobs\SyncLossAssessmentItemsToMarketData;
use App\Models\Claim;
use App\Models\ClaimStatus;
use App\Models\IncidentDetail;
use App\Models\Client;
use App\Models\LossAssessmentItem;
use App\Models\PolicyDetail;
use App\Models\SiteSetting;
use App\Models\UploadedDocument;
use App\Repositories\ClaimRepository;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{

    /**
     * Get all documents for a specific client.
     */
    public function index(Client $client): JsonResponse
    {
        $documents = $client->documents()
            ->orderBy('uploaded_at', 'desc')
            ->get()
            ->map(function ($document) {
                $document->file_url   = FileUploadService::getDocumentUrl($document->file_path);
                $document->is_image   = FileUploadService::isImageFile($document->file_path);
                $document->direct_url = $document->file_url;

                // Tamper analysis fields
                $document->tamper_checked    = (bool) $document->tamper_checked;
                $document->tamper_detected   = (bool) $document->tamper_detected;
                $document->tamper_reasons    = $document->tamper_reasons ?? [];
                $document->tamper_checked_at = $document->tamper_checked_at;

                return $document;
            });

        return response()->json($documents);
    }

    public function fileProxy($path)
    {
        try {
            // Security: Prevent directory traversal
            if (strpos($path, '..') !== false) {
                abort(403, 'Invalid file path');
            }

            // Try storage path first
            $fullPath = storage_path('app/public/' . $path);

            // Fallback to public path if not found in storage
            if (!file_exists($fullPath)) {
                $publicCandidate = public_path($path);
                if (file_exists($publicCandidate)) {
                    $fullPath = $publicCandidate;
                }
            }

            // Return 404 if file doesn't exist
            abort_unless(file_exists($fullPath), 404);

            // Get mime type
            $mimeType = mime_content_type($fullPath);

            // If mime type couldn't be detected, use a default
            if (!$mimeType) {
                $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
                $mimeType = match (strtolower($extension)) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'gif' => 'image/gif',
                    'pdf' => 'application/pdf',
                    'doc', 'docx' => 'application/msword',
                    'xls', 'xlsx' => 'application/vnd.ms-excel',
                    default => 'application/octet-stream',
                };
            }

            return response()->file($fullPath, [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'public, max-age=3600',
            ]);
        } catch (\Exception $e) {
            \Log::error('File proxy error: ' . $e->getMessage());
            abort(404, 'File not found');
        }
    }

    /**
     * Store multiple uploaded documents.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'claim_id' => 'required|exists:claims,id',
            'files' => 'required|array',
            'files.*' => [
                'required',
                'file',
                'max:51200', // 50MB (allows video uploads too)
                'mimes:jpg,jpeg,png,gif,webp,bmp,pdf,xlsx,xls,csv,doc,docx,ppt,pptx,txt,mp4,mov,avi,wmv,webm,ogg,mkv'
            ],
            'categories' => 'required|array',
            'categories.*' => 'required|string',
            'remark' => 'nullable|string|max:1000',
            'date' => 'nullable|date',
        ]);

        $claim = \App\Models\Claim::with('client')->findOrFail($request->claim_id);
        $client = $claim->client;
        $uploadedDocs = [];

        foreach ($request->file('files') as $index => $file) {
            $category = $request->categories[$index] ?? 'miscellaneous';

            // Sanitize category to be a valid folder name
            $documentType = Str::slug($category, '_');

            // Use FileUploadService to store the file
            $path = FileUploadService::uploadDocument(
                $file,
                $client->id,
                $documentType
            );

            if (!$path) {
                continue;
            }

            $imageDimensions = FileUploadService::getUploadedImageDimensions($file);

            // Prepare document data
            $claimId = $request->claim_id ?? $client->claims()->latest('id')->value('id');

            $documentData = [
                'category'      => $category,
                'original_name' => $file->getClientOriginalName(),
                'file_path'     => $path,
                'file_type'     => $file->getMimeType(),
                'file_size'     => $file->getSize(),
                'image_width'   => $imageDimensions['image_width'],
                'image_height'  => $imageDimensions['image_height'],
                'uploaded_at'   => now(),
            ];

            // Add optional fields
            if ($claimId) {
                $documentData['claim_id'] = $claimId;
            }

            // For receipt_upload category, save remark and date
            if ($category === 'receipt_upload') {
                $documentData['receipt_upload'] = $path;
                $documentData['receipt_remark'] = $request->remark;
                $documentData['receipt_uploaded_date'] = $request->date;
            }

            // Save document record
            $document = \App\Models\UploadedDocument::create($documentData);
            // Tamper analysis for images
            if (\App\Services\ImageTamperService::isImage($file->getMimeType())) {
                $analysis = \App\Services\ImageTamperService::analyze($file->getRealPath());
                $document->update([
                    'tamper_checked'    => true,
                    'tamper_detected'   => $analysis['tamper_detected'],
                    'tamper_reasons'    => $analysis['reasons'],
                    'exif_data'         => $analysis['exif_data'],
                    'tamper_checked_at' => now(),
                ]);
            }

            // Add file URL and metadata
            $document->file_url = FileUploadService::getDocumentUrl($path);
            $document->is_image = FileUploadService::isImageFile($path);
            $document->direct_url = $document->file_url;

            $uploadedDocs[] = $document;

            // Only consider explicit receipt uploads for settlement, and only if
            // all prior process steps are already completed.
            if ($category === 'receipt_upload' && !empty($documentData['claim_id'])) {
                $cs = ClaimStatus::where('claim_id', $documentData['claim_id'])->first();
                if (
                    $cs &&
                    $cs->claim_registration &&
                    $cs->survey_deputation &&
                    $cs->report_submitted &&
                    $cs->report_checked &&
                    $cs->claim_approved &&
                    $cs->dv_sent_to_client &&
                    $cs->dv_signed_from_client &&
                    $cs->forward_to_account
                ) {
                    ClaimStatus::updateOrCreate(
                        ['claim_id' => $documentData['claim_id']],
                        [
                            'claim_settlement' => 1,
                            'claim_settlement_at' => now(),
                        ]
                    );
                }
            }
        }

        if ($request->filled('claim_id')) {
            $lossAssessmentItemIds = $client->lossAssessmentItems()
                ->where('claim_id', $request->claim_id)
                ->pluck('id');

            if ($lossAssessmentItemIds->isNotEmpty()) {
                SyncLossAssessmentItemsToMarketData::dispatch(
                    $client->id,
                    (int) $request->claim_id,
                    $lossAssessmentItemIds->all()
                );
            }
        }

        return response()->json([
            'success'   => true,
            'message'   => 'Documents uploaded successfully',
            'documents' => $uploadedDocs,
        ], 201);
    }

    /**
     * Delete a specific document.
     */
    public function destroy(UploadedDocument $document): JsonResponse
    {
        // Use FileUploadService to delete the physical file
        FileUploadService::deleteDocument($document->file_path);

        // Soft-delete the database record
        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully',
        ]);
    }

    /**
     * Get a single document with proper URL.
     */
    public function show(UploadedDocument $document): JsonResponse
    {
        $document->file_url = FileUploadService::getDocumentUrl($document->file_path);
        $document->is_image = FileUploadService::isImageFile($document->file_path);
        $document->direct_url = $document->file_url;

        return response()->json($document);
    }

    public function dvVoucher(Client $client): JsonResponse
    {
        $claimId = $client->claims()->latest('id')->value('id');
        $document = \App\Models\UploadedDocument::where('category', 'signed_dv_voucher')
            ->where('claim_id', $claimId)
            ->latest('uploaded_at')
            ->first();

        $claimId = $client->claims()->latest('id')->value('id');
        if (!$claimId) {
            return response()->json(['message' => 'No claim found for this client'], 404);
        }

        $claim = app(ClaimRepository::class)->getClaimForNote($claimId);
        $policy = $claim->policyDetail;
        $incident = $claim->incidentDetail;
        $lossAssessmentItems = $claim->lossAssessmentItems ?? collect();

        $settlementAmount = (float) $lossAssessmentItems->sum(function (LossAssessmentItem $item) {
            return (float) ($item->assessed_amount ?? $item->total_amount ?? $item->claimed_amount ?? 0);
        });

        if ($settlementAmount <= 0) {
            $settlementAmount = (float) ($claim->estimated_loss ?? 0);
        }

        $authUser = request()->user();
        $companyName = (string) ($this->siteSettingValue('company_name') ?? '');
        $authorityName = (string) ($this->siteSettingValue('dv_authority_name')
            ?? $authUser?->name
            ?? '');
        $authorityPosition = (string) ($this->siteSettingValue('dv_authority_position')
            ?? $authUser?->surveyor_station
            ?? $this->formatRoleLabel($authUser?->role)
            ?? '');

        $bankAccountName = (string) ($this->siteSettingValue('dv_bank_account_name')
            ?? $companyName
            ?? '');
        $bankName = (string) ($this->siteSettingValue('dv_bank_name')
            ?? $companyName
            ?? '');
        $branchName = (string) ($this->siteSettingValue('dv_bank_branch_name')
            ?? $authUser?->surveyor_station
            ?? '');
        $accountNo = (string) ($this->siteSettingValue('dv_bank_account_no')
            ?? '');

        if (!$document) {
            return response()->json([
                'document' => null,
                'claim' => $this->buildDvClaimPayload($client, $claim, $policy, $incident, $settlementAmount),
                'bank' => [
                    'account_name' => $bankAccountName,
                    'bank_name' => $bankName,
                    'branch_name' => $branchName,
                    'account_no' => $accountNo,
                ],
                'authority' => [
                    'name' => $authorityName,
                    'position' => $authorityPosition,
                    'date' => $this->formatDate(now()),
                ],
            ]);
        }

        $document->file_url = FileUploadService::getDocumentUrl($document->file_path);

        return response()->json([
            'document' => $document,
            'claim' => $this->buildDvClaimPayload($client, $claim, $policy, $incident, $settlementAmount),
            'bank' => [
                'account_name' => $bankAccountName,
                'bank_name' => $bankName,
                'branch_name' => $branchName,
                'account_no' => $accountNo,
            ],
            'authority' => [
                'name' => $authorityName,
                'position' => $authorityPosition,
                'date' => $this->formatDate(now()),
            ],
        ]);
    }

    public function storeDvVoucher(Request $request, Client $client): JsonResponse
    {
        $request->validate([
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $file = $request->file('pdf');
        $path = FileUploadService::uploadDocument($file, $client->id, 'signed_dv_voucher');

        $claimId = $client->claims()->latest('id')->value('id');
        $document = \App\Models\UploadedDocument::create([
            'category' => 'signed_dv_voucher',
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_at' => now(),
            'claim_id' => $claimId,
        ]);

        $document->file_url = FileUploadService::getDocumentUrl($document->file_path);

        $claimId = $client->claims()->latest()->value('id');
        if ($claimId) {
            ClaimStatus::updateOrCreate(
                ['claim_id' => $claimId],
                [
                    'dv_signed_from_client' => 1,
                    'dv_signed_from_client_at' => now(),
                    'signed_dv_uploaded_by' => auth()->id(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'DV voucher uploaded successfully',
            'document' => $document,
        ], 201);
    }

    public function storeUploadDocument(Request $request, Client $client): JsonResponse
    {
        $request->validate([
            // Keeping field name `pdf` for backward compatibility with existing frontend.
            'pdf' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'remark' => ['nullable', 'string', 'max:1000'],
            'date' => ['nullable', 'date'],
            'claim_id' => ['required', 'exists:claims,id'],
        ]);

        $file = $request->file('pdf');
        $path = FileUploadService::uploadDocument($file, $client->id, 'uploaded_document');

        // Ensure the claim belongs to the client (prevents mismatched client/claim saves).
        $claimId = (int) $request->input('claim_id');
        $clientClaimId = $client->claims()->where('id', $claimId)->value('id');
        if (!$clientClaimId) {
            return response()->json(['message' => 'Invalid claim_id for this client'], 422);
        }

        $document = \App\Models\UploadedDocument::create([
            'category' => 'uploaded_document',
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'receipt_upload' => $path,
            'receipt_remark' => $request->remark,
            'receipt_uploaded_date' => $request->date,
            'claim_id' => $claimId,
            'file_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_at' => now(),
        ]);

        $document->file_url = FileUploadService::getDocumentUrl($document->file_path);

        // Store remark in claim status if available (keep existing behavior, but use the claim_id passed in)
        if ($claimId) {
            $claimStatus = ClaimStatus::where('claim_id', $claimId)->first();
            if ($claimStatus) {
                $claimStatus->update([
                    'approve_remark' => $request->remark ?? $claimStatus->approve_remark,
                ]);
            }

            // Do not mark settlement for generic uploaded documents here.
            // Settlement should only be set for explicit receipt uploads when
            // prior steps are completed (handled in the bulk `store` method).
        }

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully',
            'document' => $document,
        ], 201);
    }

    /**
     * Serve a document directly (for viewing)
     */
    public function serve($path)
    {
        $fullPath = 'public/' . $path;

        if (!Storage::exists($fullPath)) {
            abort(404);
        }

        $file = Storage::get($fullPath);
        $type = Storage::mimeType($fullPath);

        return response($file, 200)->header('Content-Type', $type);
    }

    /**
     * Mark DV as sent to client when downloaded
     */
    public function markDvSent(Request $request): JsonResponse
    {
        $request->validate([
            'claim_id' => 'required|exists:claims,id',
        ]);

        $claimId = $request->claim_id;

        if ($claimId) {
            ClaimStatus::updateOrCreate(
                ['claim_id' => $claimId],
                [
                    'dv_sent_to_client' => 1,
                    'dv_sent_to_client_at' => now(),
                    'dv_sent_by' => auth()->id(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'DV marked as sent to client',
        ]);
    }

    private function buildDvClaimPayload(Client $client, Claim $claim, ?PolicyDetail $policy, ?IncidentDetail $incident, float $settlementAmount): array
    {
        $amountFormatted = number_format($settlementAmount, 2, '.', ',');
        $claimant = trim($client->c_name . ($client->c_address ? ', ' . $client->c_address : ''));

        return [
            'department' => 'Motor',
            'claim_no' => $claim->claim_no ?? '',
            'insured_np' => $client->c_name ?? '',
            'claimant' => $claimant,
            'damage_detail' => $claim->damageType?->display_name ?? $claim->damageType?->name ?? '',
            'vehicle_no' => $policy?->vehicle_number ?? '',
            'ref_no' => $claim->claim_no ?? '',
            'insurer' => $claim->insurer ?? '',
            'policy_no' => $policy?->policy_no ?? '',
            'incident_date' => $this->formatDate($incident?->date_of_incident ?? $policy?->date_of_incident ?? $claim->deputation_date ?? $claim->created_at),
            'amount_np' => $this->toNepaliDigits($amountFormatted),
            'amount_formatted' => $amountFormatted,
            'bs_date' => sprintf(
                'विक्रम सम्वत् %s साल %s महिना %s गते रोज शुभम् ।',
                $this->toNepaliDigits(now()->format('Y')),
                $this->toNepaliDigits(now()->format('m')),
                $this->toNepaliDigits(now()->format('d'))
            ),
        ];
    }

    private function formatDate(mixed $value): string
    {
        if (!$value) {
            return '';
        }

        return Carbon::parse($value)->format('d/m/Y');
    }

    private function toNepaliDigits(string $value): string
    {
        return strtr($value, [
            '0' => '०',
            '1' => '१',
            '2' => '२',
            '3' => '३',
            '4' => '४',
            '5' => '५',
            '6' => '६',
            '7' => '७',
            '8' => '८',
            '9' => '९',
        ]);
    }

    private function formatRoleLabel(?string $role): ?string
    {
        if (!$role) {
            return null;
        }

        return Str::of($role)
            ->replace(['_', '-'], ' ')
            ->title()
            ->toString();
    }

    private function siteSettingValue(string $key): mixed
    {
        return SiteSetting::query()
            ->where('key', $key)
            ->first()?->value;
    }
}
