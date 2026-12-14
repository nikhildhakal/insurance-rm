<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\UploadedPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class UploadedPhotoSeeder extends Seeder
{
    public function run(): void
    {
        // ── Step 1: Clear existing geo data ──────────────────────────────────
        // commented to run seeder for 25 client claims
        // UploadedPhoto::query()->update([
        //     'latitude'   => null,
        //     'longitude'  => null,
        //     'place_name' => null,
        // ]);
        // $this->command->info('Cleared existing latitude, longitude, place_name from all photos.');
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->command->warn('No clients found. Please run ClientClaimSeeder first.');
            return;
        }

        $sourceFiles = collect([
            'accident1.jpeg',
            'accident2.jpeg',
            'accident3.jpg',
        ])->mapWithKeys(function ($filename) {
            return [$filename => base_path("../survey-frontend/public/img/{$filename}")];
        })->filter(fn($path) => File::exists($path));

        if ($sourceFiles->isEmpty()) {
            $this->command->warn('No source images found in survey-frontend/public/img.');
            return;
        }

        foreach ($clients as $client) {
            $folderPath = "clientdocuments/{$client->id}";
            Storage::disk('public')->makeDirectory($folderPath);

            $claimId = $client->claims()->latest('id')->value('id');
            if (!$claimId) continue;

        // commented to run seeder for 25 client claims
            // $currentOrder = UploadedPhoto::where('claim_id', $claimId)->max('sort_order') ?? 0;

            foreach ($sourceFiles as $originalName => $sourcePath) {
                $existing = UploadedPhoto::where('claim_id', $claimId)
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

                UploadedPhoto::create([
                    'claim_id' => $claimId,
                    'original_name' => $originalName,
                    'file_path' => $storedPath,
                    'file_type' => File::mimeType($sourcePath) ?: 'image/jpeg',
                    'file_size' => File::size($sourcePath) ?: 0,
                    'image_width' => $dimensions[0] ?? null,
                    'image_height' => $dimensions[1] ?? null,
                    // 'sort_order' => ++$currentOrder,
                    'uploaded_at' => now(),
                    // commented to run seeder for 25 client claims
                    // // generate random Nepal coordinates for seeding
                    // 'latitude' => $lat = $this->randomNepalLat(),
                    // 'longitude' => $lon = $this->randomNepalLon(),
                    // 'place_name' => $this->reverseGeocodeToPlace($lat, $lon),
                ]);
            }
        }

        $this->command->info('Uploaded Photos seeded for ' . UploadedPhoto::count() . ' records.');

        // commented to run seeder for 25 client claims
        //  // Also update existing uploaded photos that are missing latitude or place_name
        // // Update all photos (now all are null after the clear above)
        // $toUpdate = UploadedPhoto::whereNull('latitude')
        //     ->orWhereNull('place_name')
        //     ->get();

        // $updatedCount = 0;
        // foreach ($toUpdate as $photo) {
        //     [$lat, $lon, $place] = $this->generateNepalPlace();
        //     $photo->latitude  = $lat;
        //     $photo->longitude = $lon;
        //     $photo->place_name = $place;
        //     $photo->save();
        //     $updatedCount++;
        //     sleep(1); // respect Nominatim 1 req/sec limit
        // }

        // $this->command->info("Uploaded Photos updated with coords/place: {$updatedCount} records.");
    }

    private function randomNepalLat()
    {
        // Nepal approx lat range: 26.35 - 30.45
        return round(mt_rand(2635, 3045) / 100, 6);
    }

    private function randomNepalLon()
    {
        // Nepal approx lon range: 80.00 - 88.20
        return round(mt_rand(8000, 8820) / 100, 6);
    }

    private function reverseGeocodeToPlace($lat, $lon)
    {
        if (!$lat || !$lon) return null;
        $rlat = round((float)$lat, 5);
        $rlon = round((float)$lon, 5);
        $cacheKey = "reverse_geocode:{$rlat}:{$rlon}";
        return Cache::remember($cacheKey, 60 * 24, function () use ($rlat, $rlon) {
            try {
                $url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={$rlat}&lon={$rlon}&addressdetails=1";
                $resp = Http::withHeaders([
                    'User-Agent' => config('app.name') . ' (seeder)'
                ])->timeout(5)->get($url);
                if ($resp->ok()) {
                    $data = $resp->json();
                    $addr = $data['address'] ?? null;
                    if ($addr) {
                        // accept only results within Nepal
                        $countryCode = strtolower($addr['country_code'] ?? '');
                        if ($countryCode !== 'np') return null;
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
                // ignore
            }
            return null;
        });
    }

    /**
     * Generate a Nepal-only lat/lon and place_name, retrying up to $tries times.
     */
    private function generateNepalPlace($tries = 6)
    {
        for ($i = 0; $i < $tries; $i++) {
            $lat = $this->randomNepalLat();
            $lon = $this->randomNepalLon();
            $place = $this->reverseGeocodeToPlace($lat, $lon);
            if ($place) return [$lat, $lon, $place];
        }
        // fallback to central Kathmandu
        return [27.7172, 85.3240, 'Omkar Marga, Baneshwar, Kathmandu-31'];
    }
}
