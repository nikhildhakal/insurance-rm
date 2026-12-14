<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\SystemTestRun;
use App\Services\SystemTesting\MotorcycleSuite;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Runs the same command line tests a developer runs, against this application's database. */
class RunSystemTest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $runId) {}

    public function handle(MotorcycleSuite $suite): void
    {
        $run = SystemTestRun::find($this->runId);
        if (!$run || $run->status !== 'queued') {
            return;
        }
        $directory = $run->directory();
        File::ensureDirectoryExists($directory);
        // Start with an empty log: a folder with this run number may be left from another database.
        File::put("{$directory}/results.jsonl", '');
        $run->update(['status' => 'running', 'step' => 'Copying current settings', 'started_at' => now()]);

        try {
            $suite->export(Product::findOrFail($run->product_id), $directory);

            $run->update(['step' => 'Calculating premiums and checking schedules']);
            $this->test($run, 'premium', [config('system_testing.node_binary') ?: 'node', 'node_modules/vitest/vitest.mjs', 'run', 'src/lib/motorcycle', '--silent'], config('system_testing.frontend_path') ?: base_path('../survey-frontend'), [
                'MOTORCYCLE_DATA' => $directory,
                'UPDATE_COMPUTED' => '1',
            ]);

            if ($this->stopped()) {
                return;
            }
            $run->update(['step' => 'Creating customers, policies and endorsements']);
            $this->test($run, 'workflow', [config('system_testing.php_binary') ?: PHP_BINARY, 'vendor/bin/phpunit', 'tests/Feature/MotorcycleWorkflowTest.php'], base_path(), $this->phpEnvironment($run));

            if ($this->stopped()) {
                return;
            }
            $results = SystemTestRun::readResults("{$directory}/results.jsonl");
            $this->finish($run, collect($results)->every('passed', true) ? 'passed' : 'failed', $results);
        } catch (Throwable $e) {
            if ($this->stopped()) {
                return;
            }
            report($e);
            $this->finish($run, 'error', SystemTestRun::readResults("{$directory}/results.jsonl"), $e->getMessage());
        }
    }

    public function failed(?Throwable $e): void
    {
        SystemTestRun::whereKey($this->runId)->whereIn('status', SystemTestRun::ACTIVE)->update([
            'status' => 'error', 'error' => $e?->getMessage() ?: 'The test run stopped unexpectedly.', 'finished_at' => now(),
        ]);
    }

    /** A failing check is a normal result; no recorded check at all means the command itself broke. */
    private function test(SystemTestRun $run, string $suite, array $command, string $path, array $environment): void
    {
        $process = Process::path($path)->env($environment)->timeout(280)->start($command);
        $deadline = time() + 280;
        while ($process->running()) {
            if ($this->stopped() || time() >= $deadline) {
                $process->signal(9);
                break;
            }
            usleep(500_000);
        }
        $result = $process->wait();
        if ($this->stopped()) {
            return;
        }
        $recorded = collect(SystemTestRun::readResults($run->directory() . '/results.jsonl'))->where('suite', $suite);
        if ($recorded->isEmpty()) {
            throw new RuntimeException("The {$suite} tests did not run:\n" . Str::substr(trim($result->errorOutput() . "\n" . $result->output()), -1500));
        }
    }

    private function stopped(): bool
    {
        return SystemTestRun::whereKey($this->runId)->value('status') === 'stopped';
    }

    /** Overrides everything inherited from the application so a test run sends no mail and queues nothing. */
    private function phpEnvironment(SystemTestRun $run): array
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}");

        return [
            'APP_ENV' => 'testing',
            // Ignore a cached production configuration.
            'APP_CONFIG_CACHE' => $run->directory() . '/config-cache.php',
            'DB_CONNECTION' => $connection,
            'DB_URL' => '',
            'DB_HOST' => (string) $database['host'],
            'DB_PORT' => (string) $database['port'],
            'DB_DATABASE' => (string) $database['database'],
            'DB_USERNAME' => (string) $database['username'],
            'DB_PASSWORD' => (string) $database['password'],
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'BROADCAST_CONNECTION' => 'null',
            'MOTORCYCLE_DATA' => $run->directory(),
            'MOTORCYCLE_KEEP' => $run->keep_records ? '1' : '0',
            'SYSTEM_TESTING_ENABLED' => '1',
            'SYSTEM_TEST_USER_ID' => (string) $run->user_id,
        ];
    }

    private function finish(SystemTestRun $run, string $status, array $results, ?string $error = null): void
    {
        $run->update(['status' => $status, 'step' => null, 'results' => $results, 'error' => $error, 'finished_at' => now()]);
    }
}
