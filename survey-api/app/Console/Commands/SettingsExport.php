<?php

namespace App\Console\Commands;

use App\Services\PolicySettingsSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SettingsExport extends Command
{
    protected $signature = 'settings:export {file=settings-export.json}';
    protected $description = 'Export all underwriting settings to a JSON file (ID-free, keyed by sync_key).';

    public function handle(PolicySettingsSync $sync): int
    {
        File::put($this->argument('file'), json_encode($sync->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info('Saved ' . $this->argument('file'));
        return self::SUCCESS;
    }
}
