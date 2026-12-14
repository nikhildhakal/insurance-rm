<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Claim;
use App\Models\PhotoMetadata;
use App\Models\PhotoPrediction;
use App\Models\UploadedPhoto;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UploadedPhotoController extends Controller
{
    /**
     * Get all photos for a specific client.
     */
    public function index(Request $request, Client $client): JsonResponse
    {
        $claimIds = $client->claims()
            ->when($request->filled('claim_id'), fn($query) => $query->where('id', $request->claim_id))
            ->pluck('id');
        $photos = UploadedPhoto::with(['photoMetadata', 'prediction'])
            ->whereIn('claim_id', $claimIds)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($photo) {
                $photo->file_url = FileUploadService::getDocumentUrl($photo->photoMetadata?->file_path ?? $photo->file_path);
                if ($photo->prediction?->processed_image_path) {
                    $photo->prediction->processed_image_url = Storage::disk('public')->url($photo->prediction->processed_image_path);
                }
                return $photo;
            });

        return response()->json($photos);
    }

    /**
     * Store multiple uploaded photos.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'claim_id' => 'required|exists:claims,id',
            'client_id' => 'nullable|exists:clients,id',
            'files' => 'required|array',
            'files.*' => 'required|file|max:51200',
            'captured_at' => 'nullable|date',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'location_accuracy' => 'nullable|numeric',
        ]);
        $claim = Claim::findOrFail($request->claim_id);
        $client = $claim->client;
        $claimId = $claim->id;

        if (!$client || ($request->filled('client_id') && (int)$request->client_id !== (int)$client->id)) {
            return response()->json(['message' => 'Invalid claim_id for this client'], 422);
        }
        $force = $request->boolean('force');
        $uploadedPhotos = [];

        $claimIds = $client->claims()->pluck('id');
        $maxOrder = PhotoMetadata::whereHas('uploadedPhoto', function ($q) use ($claimIds) {
            $q->whereIn('claim_id', $claimIds);
        })->max('sort_order') ?? 0;
        foreach ($request->file('files') as $index => $file) {
            $metadata = $request->input("metadata.$index", []);
            $sha256 = $metadata['sha256'] ?? null;
            $duplicate = null;

            if ($sha256) {
                $duplicate = UploadedPhoto::query()
                    ->join('photo_metadata', 'photo_metadata.uploaded_photo_id', '=', 'uploaded_photos.id')
                    ->where('photo_metadata.sha256', $sha256)
                    ->when($claimId, fn($query) => $query->where('uploaded_photos.claim_id', '!=', $claimId))
                    ->orderBy('uploaded_photos.id')
                    ->select('uploaded_photos.id', 'uploaded_photos.original_name')
                    ->first();

                if ($duplicate && !$force) {
                    return response()->json([
                        'duplicate' => true,
                        'duplicate_of' => $duplicate->id,
                        'original_name' => $duplicate->original_name,
                        'message' => 'This photo has already been used in another claim.',
                    ], 409);
                }
            }

            $path = FileUploadService::uploadDocument($file, $client->id, 'photos');
            if (!$path) continue;

            $lat = $request->input("metadata.$index.latitude") ?? $request->input('latitude');
            $lon = $request->input("metadata.$index.longitude") ?? $request->input('longitude');
            $placeName = null;

            if ($lat && $lon) {
                $rlat = round((float)$lat, 5);
                $rlon = round((float)$lon, 5);
                $cacheKey = "reverse_geocode:{$rlat}:{$rlon}";
                $placeName = Cache::remember($cacheKey, 60 * 24, function () use ($rlat, $rlon) {
                    try {
                        $url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={$rlat}&lon={$rlon}&addressdetails=1";
                        $resp = Http::withHeaders([
                            'User-Agent' => config('app.name') . ' (contact: support@yourdomain.example)'
                        ])->timeout(5)->get($url);
                        if ($resp->ok()) {
                            $data = $resp->json();
                            $addr = $data['address'] ?? null;
                            if ($addr) {
                                $parts = [];
                                if (!empty($addr['road'])) $parts[] = $addr['road'];
                                if (!empty($addr['suburb'])) $parts[] = $addr['suburb'];
                                if (!empty($addr['city_district'])) $parts[] = $addr['city_district'];
                                if (!empty($addr['city'])) $parts[] = $addr['city'];
                                return !empty($parts) ? implode(', ', $parts) : ($data['display_name'] ?? null);
                            }
                            return $data['display_name'] ?? null;
                        }
                    } catch (\Throwable $e) {
                        // swallow and return null
                    }
                    return null;
                });
            }

            // Create uploaded photo with only the 4 core fields
            $photo = UploadedPhoto::create([
                'claim_id'      => $claimId,
                'original_name' => $file->getClientOriginalName(),
                'file_path'     => $path,
                'bill_no'       => $request->input("metadata.$index.bill_no"),
            ]);

            $dimensions = FileUploadService::getUploadedImageDimensions($file);

            $rawExif = $metadata['exif']['raw_exif'] ?? null;
            if (is_string($rawExif)) {
                $decoded = json_decode($rawExif, true);
                $rawExif = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
            }

            // Create photo metadata with everything else
            PhotoMetadata::create([
                'uploaded_photo_id'  => $photo->id,
                'original_name'      => $file->getClientOriginalName(),
                'file_path'          => $path,
                'file_type'          => $file->getMimeType(),
                'file_size'          => $file->getSize(),
                'image_width'        => $dimensions['image_width'],
                'image_height'       => $dimensions['image_height'],
                'sort_order'         => $maxOrder + $index + 1,
                'uploaded_at'        => now(),
                'captured_at'        => $request->captured_at ? Carbon::parse($request->captured_at) : null,
                'latitude'           => $lat,
                'longitude'          => $lon,
                'location_accuracy'  => $request->input("metadata.$index.location_accuracy") ?? $request->input('location_accuracy'),
                'place_name'         => $placeName,
                'sha256'             => $sha256,
                'taken_at'           => !empty($metadata['exif']['taken_at'] ?? null) ? Carbon::parse($metadata['exif']['taken_at']) : null,
                'modified_at'        => !empty($metadata['exif']['modified_at'] ?? null) ? Carbon::parse($metadata['exif']['modified_at']) : null,
                'camera_make'        => $metadata['exif']['camera_make'] ?? null,
                'camera_model'       => $metadata['exif']['camera_model'] ?? null,
                'software'           => $metadata['exif']['software'] ?? null,
                'ai_flagged'         => $this->isAiFlagged($metadata['exif'] ?? []),
                'duplicate_of'       => $duplicate?->id,
                'raw_exif'           => $rawExif,
            ]);

            $photo->file_url = FileUploadService::getDocumentUrl($path);
            $this->processPhotoPrediction($photo, $file);
            $photo->load(['photoMetadata', 'prediction']);
            if ($photo->prediction?->processed_image_path) {
                $photo->prediction->processed_image_url = Storage::disk('public')->url($photo->prediction->processed_image_path);
            }
            $uploadedPhotos[] = $photo;
        }

        return response()->json([
            'success' => true,
            'message' => 'Photos uploaded successfully',
            'photos'  => $uploadedPhotos,
        ], 201);
    }

    /**
     * Update the bill number linked to a photo.
     */
    public function updateBillLink(Request $request, UploadedPhoto $photo): JsonResponse
    {
        $validated = $request->validate([
            'bill_no' => 'nullable|string|max:255',
        ]);

        $photo->bill_no = $validated['bill_no'] ?? null;
        $photo->save();
        $photo->load('photoMetadata');

        $photo->file_url = FileUploadService::getDocumentUrl($photo->file_path);

        return response()->json([
            'success' => true,
            'message' => 'Photo bill link updated successfully',
            'photo' => $photo,
        ]);
    }

    /**
     * Delete a specific photo.
     */
    public function destroy(UploadedPhoto $photo): JsonResponse
    {
        FileUploadService::deleteDocument($photo->file_path);
        $photo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Photo deleted successfully',
        ]);
    }

    private function isAiFlagged(array $exif): bool
    {
        $missingExif = !($exif['camera_make'] ?? null)
            && !($exif['camera_model'] ?? null)
            && !($exif['gps_latitude'] ?? null)
            && !($exif['taken_at'] ?? null);

        $software = strtolower($exif['software'] ?? '');
        $editingApps = [
            'photoshop',
            'lightroom',
            'snapseed',
            'vsco',
            'picsart',
            'instagram',
            'facetune',
            'afterlight',
            'pixlr',
            'canva',
            'google photos',
            'samsung photo editor',
            'miui',
            'paint',
        ];
        $editedBySoftware = $software && collect($editingApps)->contains(
            fn($app) => str_contains($software, $app)
        );

        $takenAt = $exif['taken_at'] ?? null;
        $modifiedAt = $exif['modified_at'] ?? null;
        $timestampMismatch = $takenAt && $modifiedAt && $modifiedAt > $takenAt;

        return $missingExif || $editedBySoftware || $timestampMismatch;
    }

    private function processPhotoPrediction(UploadedPhoto $photo, $file): void
    {
        try {
            $handle = fopen($file->getRealPath(), 'r');

            $response = Http::timeout(60)
                ->attach('image', $handle, $file->getClientOriginalName())
                ->post('https://surveyapi.volcussoft.com/image');

            if (is_resource($handle)) {
                fclose($handle);
            }

            $contentType = $response->header('Content-Type');
            $processedImagePath = null;

            if ($response->successful() && str_contains((string) $contentType, 'image/')) {
                $extension = str_contains((string) $contentType, 'png') ? 'png' : 'jpg';
                $processedImagePath = "photo-predictions/{$photo->id}.{$extension}";
                Storage::disk('public')->put($processedImagePath, $response->body());
            }

            $data = str_contains((string) $contentType, 'application/json')
                ? ($response->json() ?? [])
                : [
                    'content_type' => $contentType,
                    'bytes' => strlen($response->body()),
                ];

            PhotoPrediction::updateOrCreate(
                ['photo_id' => $photo->id],
                [
                    'label' => $data['label'] ?? $data['prediction'] ?? $data['class'] ?? null,
                    'confidence' => $data['confidence'] ?? $data['score'] ?? null,
                    'processed_image_path' => $processedImagePath,
                    'raw_response' => $data,
                    'status' => $response->successful() ? 'success' : 'failed',
                    'error_message' => $response->successful() ? null : $response->body(),
                ]
            );
        } catch (\Throwable $e) {
            PhotoPrediction::updateOrCreate(
                ['photo_id' => $photo->id],
                [
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]
            );

            Log::warning('Photo prediction failed', [
                'photo_id' => $photo->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
