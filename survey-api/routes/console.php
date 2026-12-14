<?php

use App\Jobs\DMS\CleanOrphanedDocumentFilesJob;
use App\Jobs\HeartbeatJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Application as ArtisanApplication;
use App\Console\Commands\BackfillLossAssessmentClaimId;
use App\Console\Commands\FreshCommand;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

ArtisanApplication::starting(fn($artisan) => $artisan->resolveCommands([
    FreshCommand::class,
    BackfillLossAssessmentClaimId::class,
]));

Schedule::job(new CleanOrphanedDocumentFilesJob())->weekly();
Schedule::command('policy:backup-settings')->dailyAt('20:00');
Schedule::command('policy:send-expiry-notices')->everyFifteenMinutes()->withoutOverlapping();
Schedule::job(new HeartbeatJob())->everyFiveMinutes();
