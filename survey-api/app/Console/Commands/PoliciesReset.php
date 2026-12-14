<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PoliciesReset extends Command
{
    protected $signature = 'policies:reset {--force : skip confirmation}';
    protected $description = 'NON-PRODUCTION ONLY: delete all policies and policy-owned relations only. Underwriting settings, clients, users and other master data are kept.';

    private const POLICY_TABLES = [
        'deposit_collections',
        'premium_collections',
        'tax_invoices',
        'policy_approval_requests',
        'policy_documents',
        'policies',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusing to run in production.');
            return self::FAILURE;
        }
        $tables = array_values(array_filter(self::POLICY_TABLES, fn ($table) => Schema::hasTable($table)));
        $this->warn('This will delete: ' . implode(', ', $tables) . ' and reset policy/document/collection numbering counters only.');
        if (!$this->option('force') && !$this->confirm('Database: ' . DB::getDatabaseName() . ' — continue?')) {
            return self::FAILURE;
        }
        DB::transaction(function () use ($tables) {
            foreach ($tables as $table) {
                DB::table($table)->delete();
            }

            if (Schema::hasTable('numbering_sequences')) {
                DB::table('numbering_sequences')
                    ->where(function ($query) {
                        $query->where('key', 'like', 'policy:%')
                            ->orWhere('key', 'like', 'document:%')
                            ->orWhere('key', 'like', 'endorsement_no:%')
                            ->orWhere('key', 'like', 'tax_invoice:%')
                            ->orWhere('key', 'like', 'premium_collection:%')
                            ->orWhere('key', 'like', 'deposit_collection:%');
                    })
                    ->delete();
            }
        });

        $this->info('Policies and related data cleared. Underwriting setup and master data were untouched.');
        return self::SUCCESS;
    }
}
