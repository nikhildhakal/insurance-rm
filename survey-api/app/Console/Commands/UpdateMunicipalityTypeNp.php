<?php

namespace App\Console\Commands;

use Database\Seeders\MunicipalityTypeNpSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:update-municipality-type-np')]
#[Description('Populate Nepali municipality type labels')]
class UpdateMunicipalityTypeNp extends Command
{
    public function handle(): int
    {
        $this->call(MunicipalityTypeNpSeeder::class);
        $this->info('Municipality Nepali type labels updated.');

        return self::SUCCESS;
    }
}
