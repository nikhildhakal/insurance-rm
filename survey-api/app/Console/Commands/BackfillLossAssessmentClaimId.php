<?php

namespace App\Console\Commands;

use App\Models\Claim;
use App\Models\LossAssessmentItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillLossAssessmentClaimId extends Command
{
    protected $signature = 'loss-assessment:backfill-claim {--client-id= : Only backfill rows for a specific client} {--claim-id= : Force all matched rows onto a specific claim} {--dry-run : Show what would be updated without writing changes}';

    protected $description = 'Backfill claim_id on loss assessment items using vehicle particulars or the client latest claim';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $clientId = $this->option('client-id');
        $claimId = $this->option('claim-id');

        $forcedClaim = null;
        if ($claimId !== null && $claimId !== '') {
            $forcedClaim = Claim::find($claimId);

            if (!$forcedClaim) {
                $this->error("Claim {$claimId} not found.");
                return self::FAILURE;
            }
        }

        $query = LossAssessmentItem::query()
            ->whereNull('claim_id')
            ->with([
                'client:id',
                'tpVehicleParticular:id,claim_id',
            ])
            ->orderBy('id');

        if ($forcedClaim) {
            $query->where('client_id', $forcedClaim->client_id);
        } elseif ($clientId !== null && $clientId !== '') {
            $query->where('client_id', $clientId);
        }

        $total = $query->count();

        if ($total === 0) {
            $this->info('No loss assessment items need backfilling.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn('Dry run enabled. No database changes will be made.');
        }

        $progress = $this->output->createProgressBar($total);
        $progress->start();

        $updated = 0;
        $skipped = 0;
        $clientClaimCache = [];

        $query->chunkById(200, function ($items) use (
            $dryRun,
            $forcedClaim,
            &$updated,
            &$skipped,
            &$clientClaimCache,
            $progress
        ) {
            foreach ($items as $item) {
                $claimId = $forcedClaim?->id;

                if (!$claimId && $item->tpVehicleParticular?->claim_id) {
                    $claimId = (int) $item->tpVehicleParticular->claim_id;
                }

                if (!$claimId) {
                    $cacheKey = (int) $item->client_id;

                    if (!array_key_exists($cacheKey, $clientClaimCache)) {
                        $clientClaimCache[$cacheKey] = Claim::where('client_id', $cacheKey)
                            ->latest('id')
                            ->value('id');
                    }

                    $claimId = $clientClaimCache[$cacheKey];
                }

                if (!$claimId) {
                    $skipped++;
                    $this->line("Skipped loss assessment item {$item->id}: no claim found for client {$item->client_id}.");
                    $progress->advance();
                    continue;
                }

                if ($dryRun) {
                    $this->line("Would update loss assessment item {$item->id} -> claim_id {$claimId}");
                } else {
                    DB::transaction(function () use ($item, $claimId) {
                        $item->forceFill(['claim_id' => $claimId])->saveQuietly();
                    });
                }

                $updated++;
                $progress->advance();
            }
        });

        $progress->finish();
        $this->newLine(2);

        $this->info("Updated: {$updated}");
        $this->info("Skipped: {$skipped}");

        return self::SUCCESS;
    }
}
