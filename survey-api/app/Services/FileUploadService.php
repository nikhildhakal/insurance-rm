<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

class FileUploadService
{
    /**
     * Upload any file to client's folder
     * 
     * @param UploadedFile $file
     * @param int $clientId
     * @param string $documentType (policy, survey_report, etc.)
     * @return string|null
     */
    public static function uploadDocument($file, $clientId, $documentType)
    {
        if (!$file || !$clientId) {
            return null;
        }

        try {
            $folderPath = "clientdocuments/{$clientId}";
            $disk = Storage::disk('public');

            if (!$disk->exists($folderPath)) {
                $disk->makeDirectory($folderPath);
            }

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $timestamp = now()->format('Ymd_His');
            $filename = Str::slug($originalName) . "_{$timestamp}." . $extension;

            if ($disk->exists("{$folderPath}/{$filename}")) {
                $filename = "{$documentType}_{$timestamp}.{$extension}";
            }

            return $file->storeAs($folderPath, $filename, 'public');
        } catch (Throwable $e) {
            Log::error('File upload failed', [
                'client_id' => $clientId,
                'document_type' => $documentType,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Upload a file using a provided base filename (versioning support).
     * Final name: {slug(baseName)}_{timestamp}.{ext}
     */
    public static function uploadDocumentAs(UploadedFile $file, int $clientId, string $documentType, string $baseName): ?string
    {
        if (!$file || !$clientId) {
            return null;
        }

        try {
            $folderPath = "clientdocuments/{$clientId}";
            $disk = Storage::disk('public');

            if (!$disk->exists($folderPath)) {
                $disk->makeDirectory($folderPath);
            }

            $extension = $file->getClientOriginalExtension();
            $timestamp = now()->format('Ymd_His');
            $filename = Str::slug($baseName) . "_{$timestamp}." . $extension;

            if ($disk->exists("{$folderPath}/{$filename}")) {
                $filename = "{$documentType}_{$timestamp}.{$extension}";
            }

            return $file->storeAs($folderPath, $filename, 'public');
        } catch (Throwable $e) {
            Log::error('File upload failed', [
                'client_id' => $clientId,
                'document_type' => $documentType,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Delete a document
     */
    public static function deleteDocument($filePath)
    {
        if ($filePath && Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->delete($filePath);
        }
        return false;
    }

    /**
     * Get full URL for a document
     */
    // public static function getDocumentUrl($filePath)
    // {
    //     if ($filePath) {
    //         return Storage::url($filePath);
    //     }
    //     return null;
    // }

    public static function getDocumentUrl($filePath)
    {
        if (!$filePath) return null;

        $cleanPath = Str::startsWith($filePath, 'storage/') ? substr($filePath, 8) : $filePath;

        return Storage::disk('public')->url($cleanPath);  // ✅ uses APP_URL
    }

    public static function getFileMimeType($filePath)
    {
        if (!$filePath || !Storage::disk('public')->exists($filePath)) {
            return null;
        }

        return Storage::disk('public')->mimeType($filePath);
    }

    /**
     * Check if file is an image
     */
    public static function isImageFile($filePath)
    {
        $mimeType = self::getFileMimeType($filePath);
        if (!$mimeType) return false;

        return Str::startsWith($mimeType, 'image/');
    }

    public static function getUploadedImageDimensions(UploadedFile $file): array
    {
        if (!Str::startsWith((string) $file->getMimeType(), 'image/')) {
            return [
                'image_width' => null,
                'image_height' => null,
            ];
        }

        try {
            $dimensions = @getimagesize($file->getRealPath());

            if (!$dimensions || empty($dimensions[0]) || empty($dimensions[1])) {
                return [
                    'image_width' => null,
                    'image_height' => null,
                ];
            }

            return [
                'image_width' => (int) $dimensions[0],
                'image_height' => (int) $dimensions[1],
            ];
        } catch (Throwable $e) {
            Log::warning('Failed to read uploaded image dimensions', [
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'message' => $e->getMessage(),
            ]);

            return [
                'image_width' => null,
                'image_height' => null,
            ];
        }
    }
}
