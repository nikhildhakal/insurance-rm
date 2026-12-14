<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Item;
use App\Models\Legacy\LegacyWorkshop;
use App\Models\VehicleModel;
use App\Models\Workshop;
use App\Models\WorkshopRecord;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MigrateLegacyData extends Command
{
    protected $signature   = 'migrate:legacy-data {--dry-run : Preview what will be inserted without writing anything}';
    protected $description = 'Migrate data from old workshops + company_data tables into the new normalised schema';

    // In-memory caches so we don't hit the DB for every row
    private array $companyCache      = [];
    private array $modelCache        = [];
    private array $itemCache         = [];
    private array $workshopCache     = [];

    private int $skipped  = 0;
    private int $migrated = 0;
    private array $errors = [];

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('⚠  DRY RUN — nothing will be written to the database.');
        }

        $rows = LegacyWorkshop::all();
        $this->info("Found {$rows->count()} rows in old workshops table.");

        $bar = $this->output->createProgressBar($rows->count());
        $bar->start();

        foreach ($rows as $row) {
            try {
                $this->migrateRow($row, $isDryRun);
            } catch (\Throwable $e) {
                $this->errors[] = "Row #{$row->id}: " . $e->getMessage();
                $this->skipped++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("✅  Migrated : {$this->migrated}");
        $this->warn("⚠   Skipped  : {$this->skipped}");

        if (count($this->errors) > 0) {
            $this->newLine();
            $this->error('Errors:');
            foreach ($this->errors as $err) {
                $this->line("  • {$err}");
            }
        }

        return self::SUCCESS;
    }

    private function migrateRow(LegacyWorkshop $row, bool $isDryRun): void
    {
        // ── Guard: skip rows missing required fields ──────────────────────────
        if (
            empty($row->company_name) || empty($row->model_name) ||
            empty($row->items_name)   || empty($row->workshop_name)
        ) {
            $this->skipped++;
            $this->errors[] = "Row #{$row->id}: missing required field(s) — skipped.";
            return;
        }

        // ── 1. Resolve / create Company ───────────────────────────────────────
        $companyName = trim($row->company_name);
        if (!isset($this->companyCache[$companyName])) {
            if (!$isDryRun) {
                $company = Company::firstOrCreate(['name' => $companyName]);
                $this->companyCache[$companyName] = $company->id;
            } else {
                $this->companyCache[$companyName] = 0; // placeholder for dry run
            }
        }
        $companyId = $this->companyCache[$companyName];

        // ── 2. Resolve / create VehicleModel ─────────────────────────────────
        $modelName = trim($row->model_name);
        $year      = $row->year ?: null;
        $modelKey  = "{$companyId}|{$modelName}|{$year}";

        if (!isset($this->modelCache[$modelKey])) {
            if (!$isDryRun) {
                $model = VehicleModel::firstOrCreate(
                    ['company_id' => $companyId, 'name' => $modelName, 'year' => $year]
                );
                $this->modelCache[$modelKey] = $model->id;
            } else {
                $this->modelCache[$modelKey] = 0;
            }
        }
        $modelId = $this->modelCache[$modelKey];

        // ── 3. Resolve / create Item ──────────────────────────────────────────
        $itemName = trim($row->items_name);
        if (!isset($this->itemCache[$itemName])) {
            if (!$isDryRun) {
                $item = Item::firstOrCreate(['name' => $itemName]);
                $this->itemCache[$itemName] = $item->id;
            } else {
                $this->itemCache[$itemName] = 0;
            }
        }
        $itemId = $this->itemCache[$itemName];

        // ── 4. Resolve / create Workshop ─────────────────────────────────────
        $workshopName = trim($row->workshop_name);
        $workshopType = $this->normaliseWorkshopType($row->workshop_type);

        if (!isset($this->workshopCache[$workshopName])) {
            if (!$isDryRun) {
                $workshop = Workshop::firstOrCreate(
                    ['name' => $workshopName],
                    ['type' => $workshopType]
                );
                $this->workshopCache[$workshopName] = $workshop->id;
            } else {
                $this->workshopCache[$workshopName] = 0;
            }
        }
        $workshopId = $this->workshopCache[$workshopName];

        // ── 5. Parse date ─────────────────────────────────────────────────────
        $date = $this->parseDate($row->date);
        if ($date === null) {
            $this->skipped++;
            $this->errors[] = "Row #{$row->id}: could not parse date '{$row->date}' — skipped.";
            return;
        }

        // ── 6. Parse amounts ──────────────────────────────────────────────────
        $quotation = $this->parseDecimal($row->quotation_amount);
        $assessed  = $this->parseDecimal($row->assessed_amount);
        $rate      = $this->parseDecimal($row->rate);

        // ── 7. Insert WorkshopRecord ──────────────────────────────────────────
        if ($isDryRun) {
            $this->line(sprintf(
                "  [DRY] Would insert: company=%s | model=%s | item=%s | workshop=%s | date=%s | quotation=%s",
                $companyName,
                $modelName,
                $itemName,
                $workshopName,
                $date,
                $quotation
            ));
        } else {
            WorkshopRecord::create([
                'workshop_id'       => $workshopId,
                'company_id'        => $companyId,
                'model_id'          => $modelId,
                'item_id'           => $itemId,
                'rate'              => $rate,
                'quantity'          => $row->quantity ?? 1,
                'quotation_amount'  => $quotation,
                'assessed_amount'   => $assessed,
                'date'              => $date,
                'bill_type'         => $this->normaliseBillType($row->bill_type),
                'remarks'           => $row->remarks,
            ]);
        }

        $this->migrated++;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Try several common date formats found in old varchar date columns.
     */
    private function parseDate(?string $raw): ?string
    {
        if (empty($raw)) return null;

        $formats = [
            'm/d/Y',    // 9/12/2022  (your current format)
            'd/m/Y',    // 12/09/2022
            'Y-m-d',    // 2022-09-12
            'd-m-Y',    // 12-09-2022
            'n/j/Y',    // 9/12/2022 without zero-padding
            'd.m.Y',    // 12.09.2022
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, trim($raw));
                if ($date && $date->format($format) === trim($raw)) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception) {
                continue;
            }
        }

        return null;
    }

    /**
     * Strip commas, spaces and return null for blank/zero-ish values.
     */
    private function parseDecimal(?string $raw): ?float
    {
        if ($raw === null || trim($raw) === '' || trim($raw) === '0') return null;
        $clean = str_replace([',', ' '], '', trim($raw));
        return is_numeric($clean) ? (float) $clean : null;
    }

    private function normaliseWorkshopType(?string $raw): string
    {
        $val = strtolower(trim((string) $raw));
        return str_contains($val, 'auth') ? 'Authorized' : 'Local';
    }

    private function normaliseBillType(?string $raw): ?string
    {
        $val = strtolower(trim((string) $raw));
        if (in_array($val, ['pan', 'vat'])) return $val;
        return null;
    }
}
