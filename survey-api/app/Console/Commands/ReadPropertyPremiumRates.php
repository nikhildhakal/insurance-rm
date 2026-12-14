<?php

namespace App\Console\Commands;

use App\Models\PropertyRate;
use DB;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('read:property-premium-rates')]
#[Description('Read properties risk premium rates from data csv')]
class ReadPropertyPremiumRates extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $fullPath = storage_path('app/data/property_rates.csv');

        if (! is_file($fullPath)) {
            $this->error("File not found: {$fullPath}");
            return self::FAILURE;
        }

        $handle = fopen($fullPath, 'r');
        if ($handle === false) {
            $this->error("Unable to open file: {$fullPath}");
            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            $this->error('CSV file is empty.');
            fclose($handle);
            return self::FAILURE;
        }

        $header = array_map('trim', $header);

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            // Pad or trim the row so it matches the header length exactly.
            if (count($row) < count($header)) {
                $row = array_pad($row, count($header), null);
            } elseif (count($row) > count($header)) {
                $row = array_slice($row, 0, count($header));
            }

            $rows[] = array_combine($header, $row);
        }

        fclose($handle);

        $keys = ['nature_of_risk', 'nepali_name'];
        $created_at = now();
        $unique = [];
        foreach ($rows as $row) {
            $subset = array_intersect_key($row, array_flip($keys));
            $hash = md5(serialize($subset));
            $subset['nature_of_risk'] = trim($subset['nature_of_risk']);
            $subset['nepali_name'] = trim($subset['nepali_name']);
            $subset['created_at'] = $created_at;
            $unique[$hash] = $subset;
        }
        $risk_natures = array_values($unique);
        if (DB::table('risk_natures')->count() == 0) {
            DB::table('risk_natures')->insert($risk_natures);
        }

        $this->info('Parsed ' . count($rows) . ' row(s) from storage/data/property_rates.csv');

        foreach ($rows as $key => $row) {
            $this->line("Processing Key {$key}");
            $insertData = [
                'risk_group' => $this->parseNumber($row['risk_group']),
                'property_detail' => trim($row['property_detail']),
                'property_detail_nepali' => trim($row['property_detail_nepali']),
                'premium_rate' => $this->parseNumber($row['premium_rate']),
            ];
            PropertyRate::create($insertData);
        }

        return self::SUCCESS;
    }

    private function parseNumber(string $value): float
    {
        $clean = str_replace(["\u{A0}", ',', ' '], '', $value);
        $clean = trim($clean);

        return is_numeric($clean) ? (float) $clean : 0.0;
    }
}
