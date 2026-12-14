<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingsReset extends Command
{
    protected $signature = 'settings:reset {--force : skip confirmation}';
    protected $description = 'NON-PRODUCTION ONLY: delete all policies and all underwriting settings (departments, products, rates, formulas, templates, VAT/commission/reinsurance/limits). Clients and lookups are kept.';

    private const TABLES = [
        'deposit_collections', 'premium_collections', 'tax_invoices', 'policy_approval_requests', 'policy_documents', 'policies',
        'policy_warranty_template_endorsement_numbers', 'policy_warranty_templates', 'policy_rate_rules', 'policy_formula_rules',
        'policy_product_formula_settings', 'department_lookup_settings', 'classwise_vat_settings', 'commission_tds_settings',
        'reinsurance_calculations', 'reinsurance_settings', 'branch_product_sum_insured_limits', 'products', 'departments',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusing to run in production.');
            return self::FAILURE;
        }
        $tables = array_values(array_filter(self::TABLES, fn ($t) => Schema::hasTable($t)));
        $this->warn('This will EMPTY: ' . implode(', ', $tables));
        if (!$this->option('force') && !$this->confirm('Database: ' . DB::getDatabaseName() . ' — continue?')) {
            return self::FAILURE;
        }
        Schema::disableForeignKeyConstraints();
        foreach ($tables as $t) DB::table($t)->truncate();
        Schema::enableForeignKeyConstraints();
        $this->info('Done. Now import: php artisan settings:import <file> --mode=replace');
        return self::SUCCESS;
    }
}
