<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\UploadedDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class UploadedDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run ClientClaimSeeder first.');
            return;
        }

        $sourceFiles = collect([
            'bluebook.jpeg' => 'bill_book',
            'claim-form.jpg' => 'claim_form',
            'driver-license.jpg' => 'driver_license',
            'muchulka.jpg' => 'muchulka',
            'police-report.jpg' => 'police_report',
        ])->map(function ($category, $filename) {
            return [
                'path' => base_path("../survey-frontend/public/img/{$filename}"),
                'category' => $category,
            ];
        })->filter(function ($item) {
            return File::exists($item['path']);
        });

        if ($sourceFiles->isEmpty()) {
            $this->command->warn('No source documents found in survey-frontend/public/img.');
            return;
        }

        foreach ($clients as $client) {
            $folderPath = "clientdocuments/{$client->id}";
            Storage::disk('public')->makeDirectory($folderPath);

            foreach ($sourceFiles as $originalName => $item) {
                $sourcePath = $item['path'];
                $category = $item['category'];

                $claimId = $client->claims()->latest('id')->value('id');
                if (!$claimId) continue;

                $existing = UploadedDocument::where('claim_id', $claimId)
                    ->where('category', $category)
                    ->where('original_name', $originalName)
                    ->first();

                if ($existing) {
                    continue;
                }

                $extension = pathinfo($originalName, PATHINFO_EXTENSION);
                $baseName = pathinfo($originalName, PATHINFO_FILENAME);
                $storedFilename = "{$baseName}_seed_client_{$client->id}.{$extension}";
                $storedPath = "{$folderPath}/{$storedFilename}";

                Storage::disk('public')->put($storedPath, File::get($sourcePath));

                $dimensions = @getimagesize($sourcePath) ?: [null, null];

                UploadedDocument::create([
                    'claim_id' => $claimId,
                    'category' => $category,
                    'original_name' => $originalName,
                    'file_path' => $storedPath,
                    'file_type' => File::mimeType($sourcePath) ?: 'image/jpeg',
                    'file_size' => File::size($sourcePath) ?: 0,
                    'image_width' => $dimensions[0] ?? null,
                    'image_height' => $dimensions[1] ?? null,
                    'uploaded_at' => now(),
                ]);
            }
        }

        $this->command->info('Uploaded Documents seeded for ' . UploadedDocument::count() . ' records.');
    }
}
