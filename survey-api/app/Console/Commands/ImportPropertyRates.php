<?php

namespace App\Console\Commands;

use App\Models\PropertyRate;
use App\Models\RiskNature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ImportPropertyRates extends Command
{
    protected $signature = 'import:property-rates {path}';
    protected $description = 'Import risk natures and property rates from an xlsx file';

    public function handle()
    {
        $path = $this->argument('path');

        if (!file_exists($path)) {
            $this->error("File not found: $path");
            return 1;
        }

        try {
            // Load all sheets
            $sheets = Excel::toCollection(null, $path);

            // Get the third sheet (index 2)
            if (!isset($sheets[2])) {
                $this->error("The Excel file does not have a third sheet/tab.");
                $this->info("Available sheets: " . count($sheets));
                return 1;
            }

            $sheet = $sheets[2]; // Third sheet (0-indexed)

            $this->info("Reading data from sheet #3 (index 2)");

            if ($sheet->isEmpty()) {
                $this->error("The third sheet is empty or could not be read.");
                return 1;
            }

            // Skip header row (row 0)
            $rows = $sheet->skip(1)->filter(function ($row) {
                // Check if Nature of the risk (index 2) is not empty
                return isset($row[2]) && !is_null($row[2]) && trim($row[2]) !== '';
            });

            if ($rows->isEmpty()) {
                $this->error("No data rows found in the third sheet.");
                return 1;
            }

            $this->info("Found " . $rows->count() . " data rows to process.");

            DB::beginTransaction();

            try {
                // STEP 1: Get unique Nature of the risk values and insert into risk_natures
                $uniqueNatureNames = $rows->pluck(2)
                    ->map(fn($v) => trim($v))
                    ->unique()
                    ->values();

                $natureCount = 0;
                foreach ($uniqueNatureNames as $natureName) {
                    RiskNature::firstOrCreate([
                        'nature_of_risk' => $natureName
                    ], [
                        'nepali_name' => null // Keep empty for now
                    ]);
                    $natureCount++;
                }

                $this->info("Inserted/confirmed " . $natureCount . " unique risk natures.");

                // STEP 2: Insert property_rates
                $count = 0;
                $skipped = 0;

                foreach ($rows as $rowIndex => $row) {
                    $natureName = trim($row[2]);

                    // Find the risk nature
                    $riskNature = RiskNature::where('nature_of_risk', $natureName)->first();

                    if (!$riskNature) {
                        $this->warn("Skipping row " . ($rowIndex + 1) . " - no matching risk_nature for: $natureName");
                        $skipped++;
                        continue;
                    }

                    // Get property details - handle both English and Nepali
                    $propertyDetailEnglish = isset($row[4]) ? trim($row[4]) : '';
                    $propertyDetailNepali = isset($row[5]) ? trim($row[5]) : null;

                    // If Nepali is empty or same as English, set to null
                    if (empty($propertyDetailNepali) || $propertyDetailNepali === $propertyDetailEnglish) {
                        $propertyDetailNepali = null;
                    }

                    // Get premium rate - handle potential issues
                    $premiumRate = isset($row[6]) ? floatval($row[6]) : 0;

                    // Create property rate - removed risk_signal_number
                    PropertyRate::create([
                        'risk_group'              => $riskNature->id,
                        'property_detail'         => $propertyDetailEnglish,
                        'property_detail_nepali'  => $propertyDetailNepali,
                        'premium_rate'            => $premiumRate,
                    ]);

                    $count++;
                }

                DB::commit();
                $this->info("Successfully inserted $count property_rates rows.");
                if ($skipped > 0) {
                    $this->warn("Skipped $skipped rows due to missing risk nature.");
                }
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Import failed: " . $e->getMessage());
                $this->error("Stack trace: " . $e->getTraceAsString());
                return 1;
            }

            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to read Excel file: " . $e->getMessage());
            return 1;
        }
    }
}
