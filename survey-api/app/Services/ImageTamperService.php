<?php

namespace App\Services;

use Symfony\Component\Process\Process;

class ImageTamperService
{
    private static array $editingSoftware = [
        'photoshop',
        'gimp',
        'lightroom',
        'affinity',
        'snapseed',
        'pixelmator',
        'paint.net',
        'canva',
        'illustrator',
        'inkscape',
        'capture one',
    ];

    private static array $imageTypes = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
    ];

    public static function analyze(string $filePath): array
    {
        $result = [
            'tamper_detected' => false,
            'reasons'         => [],
            'exif_data'       => [],
        ];

        $mime = mime_content_type($filePath);
        if (!in_array($mime, self::$imageTypes)) {
            return $result;
        }

        $process = new Process(['exiftool', '-json', '-all', $filePath]);
        $process->run();

        if (!$process->isSuccessful() || empty($process->getOutput())) {
            $result['reasons'][] = 'Could not read metadata';
            $result['tamper_detected'] = true;
            return $result;
        }

        $exifArray = json_decode($process->getOutput(), true);
        $exif = $exifArray[0] ?? [];
        $result['exif_data'] = $exif;

        $software = strtolower($exif['Software'] ?? '');

        // ── Known scanner/scan-app software — NOT suspicious ──────────────────
        $scannerSoftware = [
            'camscanner',
            'adobe scan',
            'microsoft lens',
            'office lens',
            'genius scan',
            'scanbot',
            'turboscan',
            'scanner pro',
            'google photoscan',
            'hp smart',
            'epson',
            'canon',
            'brother',
            'fujitsu',
            'twain',
            'wia',
            'naps2',
            'pdfsam',
            'scansnap',
        ];

        $isScannerApp = $software && collect($scannerSoftware)
            ->contains(fn($s) => str_contains($software, $s));

        // ── Known editing software — ALWAYS suspicious ─────────────────────────
        $editingSoftware = [
            'photoshop',
            'gimp',
            'lightroom',
            'affinity',
            'snapseed',
            'pixelmator',
            'paint.net',
            'canva',
            'illustrator',
            'inkscape',
            'capture one',
            'picsart',
            'facetune',
            'meitu',
        ];

        $isEditingSoftware = $software && collect($editingSoftware)
            ->contains(fn($s) => str_contains($software, $s));

        // ── Check 1: Editing software ──────────────────────────────────────────
        if ($isEditingSoftware) {
            $result['reasons'][] = "Edited with software: {$exif['Software']}";
            $result['tamper_detected'] = true;
        }

        // ── Check 2: Date mismatch ─────────────────────────────────────────────
        $dateOriginal = $exif['DateTimeOriginal'] ?? $exif['CreateDate'] ?? null;
        $dateModified = $exif['ModifyDate'] ?? $exif['DateTime'] ?? null;
        if ($dateOriginal && $dateModified && $dateOriginal !== $dateModified) {
            $result['reasons'][] = "Modified after capture (original: {$dateOriginal}, modified: {$dateModified})";
            $result['tamper_detected'] = true;
        }

        // ── Check 3: No camera — but SKIP if it's a scanner app or PDF ─────────
        $hasCamera = !empty($exif['Make']) || !empty($exif['Model']);
        $hasCapureDate = !empty($dateOriginal);

        if (!$hasCamera && !$isScannerApp) {
            // Only flag if ALSO missing capture date — one missing alone is common
            if (!$hasCapureDate) {
                $result['reasons'][] = 'No camera or capture info (possible screenshot or web image)';
                $result['tamper_detected'] = true;
            }
        }

        // ── Check 4: XMP edit history ──────────────────────────────────────────
        if (!empty($exif['HistoryAction']) || !empty($exif['History'])) {
            $result['reasons'][] = 'Edit history found in metadata';
            $result['tamper_detected'] = true;
        }

        return $result;
    }
    public static function isImage(string $mime): bool
    {
        return in_array($mime, self::$imageTypes);
    }
}
