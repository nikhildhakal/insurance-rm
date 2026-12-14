<?php

namespace App\Console\Commands;

use App\Services\DocumentNumberService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PoliciesApplyApprovedNumbers extends Command
{
    protected $signature = 'policies:apply-approved-numbers {--dry-run : show the changes without saving} {--force : skip confirmation}';
    protected $description = 'Number already approved policies: document number = policy number, or an endorsement number for endorsements.';

    public function handle(DocumentNumberService $numbers): int
    {
        $dryRun = (bool) $this->option('dry-run');
        if (!$dryRun && !$this->option('force') && !$this->confirm('Database: ' . DB::getDatabaseName() . ' — update approved policy numbers?')) {
            return self::FAILURE;
        }

        $changes = [];
        DB::beginTransaction();
        try {
            $approved = DB::table('policies')->whereNotNull('verified_at')->whereNull('deleted_at')->orderBy('approved_at')->orderBy('id')->lockForUpdate()->get();
            foreach ($approved as $policy) {
                foreach ($numbers->applyApprovalNumbers($policy) as $column => $new) {
                    $changes[] = [$policy->id, $policy->policy_type, $column, $policy->{$column}, $new];
                }
            }
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->table(['Policy ID', 'Policy Type', 'Column', 'Old', 'New'], $changes);
        $this->info(count($changes) . ($dryRun ? ' number(s) would change. Nothing was saved.' : ' number(s) updated.'));

        return self::SUCCESS;
    }
}
