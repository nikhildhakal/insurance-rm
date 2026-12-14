<?php

namespace App\Console\Commands;

use App\Services\PolicySettingsSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SettingsImport extends Command
{
    protected $signature = 'settings:import {file} {--mode=merge : merge|replace} {--dry-run}';
    protected $description = 'Import underwriting settings (departments, products, rates, formulas, templates, lookups) from a settings:export file.';

    public function handle(PolicySettingsSync $sync): int
    {
        $mode = $this->option('mode');
        if ($mode === 'replace' && app()->isProduction() && !config('app.allow_settings_replace') && !$this->option('dry-run')) {
            $this->error('Replace is disabled in production.');
            return self::FAILURE;
        }
        $report = $sync->import(json_decode(File::get($this->argument('file')), true), $mode, (bool) $this->option('dry-run'));
        foreach ($report as $section => $c) {
            $this->line(sprintf('%-20s +%d ~%d =%d -%d blocked:%d', $section, $c['created'], $c['updated'], $c['unchanged'], $c['pruned'], count($c['blocked'])));
            foreach ($c['blocked'] as $b) $this->warn("   $b");
        }
        $this->info($this->option('dry-run') ? 'Dry run: nothing saved.' : 'Imported.');
        return self::SUCCESS;
    }
}
